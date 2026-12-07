<?php

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Messaging\Sms\FakeSmsGateway;
use App\Domain\Messaging\Sms\SmsGateway;
use App\Domain\Platform\Demo\DemoSmsPreview;
use App\Domain\Platform\Demo\DemoWorkshop;
use App\Http\Middleware\EnsureDemoUser;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

const DEMO_TEST_CARD = '4242424242424242';

beforeEach(function () {
    Storage::fake('invoices_archive');
    Storage::fake('documents');
    FakeSmsGateway::reset();

    config([
        'kfz_demo.seed_enabled' => true,
        'kfz_demo.customers' => 5,
        'kfz_demo.readonly.password' => 'Demo-Passw0rd-Test',
        'kfz_demo.accounts.owner.password' => 'Owner-Passw0rd-Test',
    ]);

    $this->demoCompany = app(DemoWorkshop::class)->seed();
    $this->demoUser = User::withoutCompanyScope()->where('email', 'demo@kfz.example')->firstOrFail();
    $this->ownerUser = User::withoutCompanyScope()->where('email', config('kfz_demo.accounts.owner.email'))->firstOrFail();

    // Faked after seeding (the seeder may render PDFs): any provider call made
    // by the endpoints under test is recorded and asserted against below.
    Http::fake();

    [$this->customer, $this->appointment] = withTenant($this->demoCompany, function (): array {
        $customer = Customer::query()->whereHas('vehicles')->orderBy('created_at')->firstOrFail();
        $customer->forceFill(['mobile' => '+49 151 23456789'])->saveQuietly();

        $appointment = Appointment::query()->create([
            'customer_id' => $customer->id,
            'vehicle_id' => $customer->vehicles()->value('id'),
            'title' => 'Inspektion',
            'starts_at' => now()->addDays(2)->setTime(8, 30),
            'ends_at' => now()->addDays(2)->setTime(10, 0),
            'status' => 'geplant',
            'source' => 'manual',
        ]);

        return [$customer, $appointment];
    });
});

/**
 * Fingerprint of every table except framework bookkeeping (sessions, cache).
 *
 * @return array<string, string>
 */
function demoTablesFingerprint(): array
{
    $ignored = ['sessions', 'cache', 'cache_locks', 'sqlite_sequence'];

    // Schema::getTables() works on SQLite and Postgres alike (the suite runs on both).
    return collect(Schema::getTables())
        ->reject(fn (array $table): bool => DB::connection()->getDriverName() === 'pgsql'
            && $table['schema'] !== 'public')
        ->pluck('name')
        ->reject(fn (string $table): bool => in_array($table, $ignored, true))
        ->sort()
        ->mapWithKeys(fn (string $table): array => [$table => md5((string) json_encode(DB::table($table)->get()))])
        ->all();
}

function assertNoSmsLeftTheBuilding(): void
{
    expect(FakeSmsGateway::$sent)->toBe([]);
    Http::assertNothingSent();
}

// --- Demo SMS ---------------------------------------------------------------

test('demo user gets the rendered German appointment reminder without anything being sent or stored', function () {
    $this->mock(SmsGateway::class)->shouldNotReceive('send');
    $before = demoTablesFingerprint();

    $response = $this->actingAs($this->demoUser)->postJson('/api/v1/demo/sms/preview', [
        'type' => 'appointment_reminder',
        'appointment_id' => $this->appointment->id,
    ]);

    $response->assertOk()
        ->assertJsonPath('demo_sms.type', 'appointment_reminder')
        ->assertJsonPath('demo_sms.to', '+49 151 ••••• 89')
        ->assertJsonPath('demo_sms.sender', config('sms.seven_io.sender'));

    $plate = withTenant($this->demoCompany, fn () => $this->appointment->vehicle()->value('plate'));
    $text = $response->json('demo_sms.text');
    $expectedDate = $this->appointment->starts_at->copy()->timezone('Europe/Berlin');

    expect($text)
        ->toContain($this->demoCompany->name)
        ->toContain('Erinnerung an Ihren Termin am '.$expectedDate->format('d.m.Y').' um '.$expectedDate->format('H:i').' Uhr')
        ->toContain((string) $plate)
        ->not->toContain('{{');
    expect($response->json('demo_sms.to'))->not->toContain('23456789');

    expect(demoTablesFingerprint())->toBe($before);
    assertNoSmsLeftTheBuilding();
});

test('demo user gets the vehicle-ready notice and real workshop templates', function () {
    $before = demoTablesFingerprint();

    $ready = $this->actingAs($this->demoUser)->postJson('/api/v1/demo/sms/preview', [
        'type' => 'vehicle_ready',
        'customer_id' => $this->customer->id,
    ])->assertOk();

    expect($ready->json('demo_sms.text'))
        ->toContain('ist fertig und kann abgeholt werden')
        ->toContain(CustomerDisplayName::for($this->customer));

    $template = $this->actingAs($this->demoUser)->postJson('/api/v1/demo/sms/preview', [
        'type' => 'template',
        'customer_id' => $this->customer->id,
        'template_key' => 'hu_reminder_7',
    ])->assertOk()->assertJsonPath('demo_sms.template_key', 'hu_reminder_7');

    expect($template->json('demo_sms.text'))->toContain('HU für')->not->toContain('{{');

    expect(demoTablesFingerprint())->toBe($before);
    assertNoSmsLeftTheBuilding();
});

test('demo sms preview validates its input', function () {
    $this->actingAs($this->demoUser)->postJson('/api/v1/demo/sms/preview', ['type' => 'nope'])
        ->assertUnprocessable();

    $this->actingAs($this->demoUser)->postJson('/api/v1/demo/sms/preview', [
        'type' => 'template',
        'customer_id' => $this->customer->id,
        'template_key' => 'does_not_exist',
    ])->assertUnprocessable()->assertJsonValidationErrors('template_key');

    withTenant($this->demoCompany, fn () => $this->customer->forceFill(['mobile' => null, 'phone' => null])->saveQuietly());

    $this->actingAs($this->demoUser)->postJson('/api/v1/demo/sms/preview', [
        'type' => 'vehicle_ready',
        'customer_id' => $this->customer->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('customer_id');

    assertNoSmsLeftTheBuilding();
});

test('a non-demo user is refused by the demo sms endpoint', function () {
    $this->actingAs($this->ownerUser)->postJson('/api/v1/demo/sms/preview', [
        'type' => 'vehicle_ready',
        'customer_id' => $this->customer->id,
    ])->assertForbidden()
        ->assertExactJson(['message' => EnsureDemoUser::MESSAGE]);

    assertNoSmsLeftTheBuilding();
});

test('demo routes are guarded by EnsureDemoUser', function () {
    $demoRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route): bool => str_starts_with($route->uri(), 'api/v1/demo/'));

    expect($demoRoutes->count())->toBe(3);

    foreach ($demoRoutes as $route) {
        expect($route->gatherMiddleware())->toContain(EnsureDemoUser::class);
    }
});

test('phone numbers are always masked', function () {
    $cases = [
        '+49 151 23456789' => '+49 151 ••••• 89',
        '0171 1234567' => '+49 171 ••••• 67',
        '0049 160 9876543' => '+49 160 ••••• 43',
    ];

    foreach ($cases as $raw => $masked) {
        expect(DemoSmsPreview::maskPhone($raw))->toBe($masked);
    }
});

// --- Demo checkout ----------------------------------------------------------

test('demo user can simulate a checkout without anything being persisted', function () {
    $target = Plan::query()->where('is_public', true)->where('id', '!=', $this->demoCompany->plan_id)->orderBy('sort')->firstOrFail();
    $planBefore = $this->demoCompany->plan_id;
    $before = demoTablesFingerprint();

    $this->actingAs($this->demoUser)->postJson('/api/v1/demo/checkout', ['plan' => $target->key])
        ->assertOk()
        ->assertJsonPath('data.demo', true)
        ->assertJsonPath('data.plan.key', $target->key)
        ->assertJsonPath('data.message', "Tarif {$target->name} – Demo aktiviert");

    expect(Company::query()->findOrFail($this->demoCompany->id)->plan_id)->toBe($planBefore);
    expect(demoTablesFingerprint())->toBe($before);
    Http::assertNothingSent();
});

test('demo user can list plans for the demo checkout', function () {
    $this->actingAs($this->demoUser)->getJson('/api/v1/demo/plans')
        ->assertOk()
        ->assertJsonPath('data.current_plan', 'enterprise')
        ->assertJsonStructure(['data' => ['plans' => [['key', 'name', 'price_monthly_cents', 'features']]]]);
});

test('a non-demo user is refused by the demo checkout', function () {
    $this->actingAs($this->ownerUser)->postJson('/api/v1/demo/checkout', ['plan' => 'starter'])
        ->assertForbidden()
        ->assertExactJson(['message' => EnsureDemoUser::MESSAGE]);

    $this->actingAs($this->ownerUser)->getJson('/api/v1/demo/plans')->assertForbidden();
});

test('demo checkout rejects card-like fields', function () {
    $plan = Plan::query()->where('is_public', true)->orderBy('sort')->firstOrFail();

    $bodies = [
        'card_number' => ['card_number' => DEMO_TEST_CARD],
        'number' => ['number' => DEMO_TEST_CARD],
        'cvc' => ['cvc' => '123'],
        'cvv' => ['cvv' => '123'],
        'exp' => ['exp' => '12/30'],
        'exp_month' => ['exp_month' => '12', 'exp_year' => '30'],
        'nested' => ['payment' => ['cardNumber' => DEMO_TEST_CARD]],
        'pan as value' => ['note' => '4242 4242 4242 4242'],
        'holder' => ['holder' => 'Max Mustermann'],
        'unknown key' => ['coupon' => 'X'],
    ];

    foreach ($bodies as $label => $extra) {
        $response = $this->actingAs($this->demoUser)->postJson('/api/v1/demo/checkout', ['plan' => $plan->key, ...$extra]);

        expect($response->status())->toBe(422, $label);
        expect($response->getContent())->not->toContain('4242')->not->toContain('Mustermann');
    }
});

test('card values never reach the logs', function () {
    Log::spy();

    $this->actingAs($this->demoUser)->postJson('/api/v1/demo/checkout', [
        'plan' => 'starter',
        'card_number' => DEMO_TEST_CARD,
        'cvc' => '987',
        'expiry' => '12/30',
    ])->assertUnprocessable();

    $this->actingAs($this->demoUser)->postJson('/api/v1/demo/checkout', ['plan' => 'starter'])->assertOk();

    /** @var MockInterface $spy */
    $spy = Log::getFacadeRoot();

    foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug', 'log', 'write'] as $level) {
        $spy->shouldNotHaveReceived($level, function (mixed ...$args): bool {
            $dump = (string) json_encode($args);

            return str_contains($dump, DEMO_TEST_CARD) || str_contains($dump, '987');
        });
    }

    $spy->shouldNotHaveReceived('channel');
    $spy->shouldNotHaveReceived('stack');
});
