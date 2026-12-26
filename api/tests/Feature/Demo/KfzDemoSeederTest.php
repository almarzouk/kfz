<?php

use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Platform\Demo\DemoWorkshop;
use App\Models\Appointment;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerSubscription;
use App\Models\InspectionReport;
use App\Models\Part;
use App\Models\PortalAccount;
use App\Models\TimeEntry;
use App\Models\TireStorage;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Database\Seeders\KfzDemoSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('invoices_archive');
    Storage::fake('documents');
});

function demoCounts(string $companyId): array
{
    return [
        'customers' => Customer::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'vehicles' => Vehicle::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'work_orders' => WorkOrder::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'quotes' => BillingDocument::withoutCompanyScope()->where('company_id', $companyId)->where('type', BillingDocumentType::Quote)->count(),
        'invoices' => BillingDocument::withoutCompanyScope()->where('company_id', $companyId)->where('type', BillingDocumentType::Invoice)->count(),
        'appointments' => Appointment::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'inspections' => InspectionReport::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'users' => User::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'parts' => Part::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'tyre_sets' => TireStorage::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'contracts' => CustomerSubscription::withoutCompanyScope()->where('company_id', $companyId)->count(),
        'clocked' => TimeEntry::withoutCompanyScope()->where('company_id', $companyId)->count(),
    ];
}

test('demo seeder does nothing unless explicitly enabled', function () {
    $this->seed(KfzDemoSeeder::class);

    expect(DemoWorkshop::find())->toBeNull()
        ->and(User::withoutCompanyScope()->where('email', 'demo@kfz.example')->exists())->toBeFalse();
});

test('demo seeder creates 100 customers with history and is idempotent', function () {
    config([
        'kfz_demo.seed_enabled' => true,
        'kfz_demo.accounts.owner.password' => 'Owner-Passw0rd-Test',
        'kfz_demo.readonly.password' => 'Demo-Passw0rd-Test',
    ]);

    $this->seed(KfzDemoSeeder::class);

    $company = DemoWorkshop::find();
    expect($company)->not->toBeNull();

    $first = demoCounts($company->id);

    expect($first['customers'])->toBe(100)
        ->and($first['vehicles'])->toBeGreaterThanOrEqual(100)
        ->and($first['work_orders'])->toBeGreaterThan(100)
        ->and($first['quotes'])->toBeGreaterThan(10)
        ->and($first['invoices'])->toBeGreaterThan(50)
        ->and($first['appointments'])->toBeGreaterThan(50)
        ->and($first['inspections'])->toBeGreaterThan(10)
        ->and($first['users'])->toBe(6)
        ->and($first['parts'])->toBe(16)
        ->and($first['tyre_sets'])->toBeGreaterThan(20)
        ->and($first['contracts'])->toBe(22)
        ->and($first['clocked'])->toBeGreaterThan(500);

    $oldest = WorkOrder::withoutCompanyScope()->where('company_id', $company->id)->min('created_at');
    expect(now()->diffInMonths($oldest, true))->toBeGreaterThan(12)->toBeLessThanOrEqual(24.5);

    $emails = Customer::withoutCompanyScope()->where('company_id', $company->id)->pluck('email');
    expect($emails->every(fn (string $email): bool => str_ends_with($email, '@example.de') || str_ends_with($email, '@example.com')))->toBeTrue();

    $demo = User::withoutCompanyScope()->where('email', 'demo@kfz.example')->firstOrFail();
    expect($demo->is_demo)->toBeTrue()
        ->and(Hash::check('Demo-Passw0rd-Test', $demo->password))->toBeTrue();

    $owner = User::withoutCompanyScope()->where('email', config('kfz_demo.accounts.owner.email'))->firstOrFail();
    expect($owner->is_demo)->toBeFalse()
        ->and(Hash::check('Owner-Passw0rd-Test', $owner->password))->toBeTrue();

    expect(PortalAccount::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);

    $this->seed(KfzDemoSeeder::class);

    expect(demoCounts($company->id))->toBe($first)
        ->and(Company::query()->where('slug', DemoWorkshop::SLUG)->count())->toBe(1);
});

test('generated passwords are printed once and kept on later runs', function () {
    config(['kfz_demo.seed_enabled' => true, 'kfz_demo.customers' => 3]);

    $lines = [];
    $workshop = app(DemoWorkshop::class)->reportUsing(function (string $line) use (&$lines): void {
        $lines[] = $line;
    });

    $workshop->ensureAccounts();

    $generated = array_values(array_filter($lines, fn (string $line): bool => str_contains($line, 'generiert')));
    expect($generated)->toHaveCount(6)
        ->and(implode("\n", $generated))->toContain('DEMO_READONLY_PASSWORD')
        ->toContain('KFZ_SEED_MECHANIC_PASSWORD');

    $hash = User::withoutCompanyScope()->where('email', 'demo@kfz.example')->value('password');

    $lines = [];
    $workshop->ensureAccounts();

    expect(array_filter($lines, fn (string $line): bool => str_contains($line, 'generiert')))->toBe([])
        ->and(User::withoutCompanyScope()->where('email', 'demo@kfz.example')->value('password'))->toBe($hash);
});

test('demo reset rebuilds only the demo workshop', function () {
    config(['kfz_demo.seed_enabled' => true, 'kfz_demo.customers' => 5]);

    ['companyA' => $other] = createTenantPair();
    $foreign = withTenant($other, fn () => Customer::query()->create(['type' => 'private', 'last_name' => 'Fremd']));

    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    $company = DemoWorkshop::find();
    $before = demoCounts($company->id);
    $staffCustomer = withTenant($company, fn () => Customer::query()->create(['type' => 'private', 'last_name' => 'Nachtrag']));

    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    expect(demoCounts($company->id))->toBe($before)
        ->and(Customer::withoutCompanyScope()->whereKey($staffCustomer->id)->exists())->toBeFalse()
        ->and(Customer::withoutCompanyScope()->whereKey($foreign->id)->exists())->toBeTrue();
});

test('demo reset is a no-op when seeding is disabled', function () {
    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    expect(DemoWorkshop::find())->toBeNull();
});
