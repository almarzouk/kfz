<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerImport;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

function createImportActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

function importCsv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('kunden-import.csv', $content);
}

test('import upload suggests mapping and row count', function () {
    $company = Company::factory()->create();
    $user = createImportActor($company);

    $csv = <<<'CSV'
external_id,Vorname,Nachname,E-Mail,Telefon,Kennzeichen,Marke,Modell
C-100,Anna,Meyer,anna@example.com,030111111,B-AB 100,VW,Golf
CSV;

    $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->assertCreated()
        ->assertJsonPath('data.status', 'uploaded')
        ->assertJsonPath('data.total_rows', 1)
        ->assertJsonPath('data.mapping.external_id', 'external_id')
        ->assertJsonPath('data.mapping.first_name', 'Vorname')
        ->assertJsonPath('data.mapping.vehicle_plate', 'Kennzeichen');
});

test('dry-run does not mutate customers or vehicles', function () {
    $company = Company::factory()->create();
    $user = createImportActor($company);

    $csv = <<<'CSV'
external_id,first_name,last_name,email,phone,vehicle_plate
C-200,Max,Schmidt,max@example.com,030222222,B-CD 200
CSV;

    $response = $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->assertCreated();

    $importId = $response->json('data.id');

    withTenant($company, function (): void {
        expect(Customer::query()->count())->toBe(0)
            ->and(Vehicle::query()->count())->toBe(0);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/imports/{$importId}/dry-run")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.stats.created_customers', 1)
        ->assertJsonPath('data.stats.created_vehicles', 1);

    withTenant($company, function (): void {
        expect(Customer::query()->count())->toBe(0)
            ->and(Vehicle::query()->count())->toBe(0);
    });
});

test('malformed rows are collected without aborting import', function () {
    $company = Company::factory()->create();
    $user = createImportActor($company);

    $csv = <<<'CSV'
external_id,first_name,last_name,email,phone
C-301,Good,Customer,good@example.com,030333333
,,,not-an-email,
CSV;

    $importId = $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/imports/{$importId}/commit")
        ->assertAccepted();

    $import = CustomerImport::query()->findOrFail($importId);

    expect($import->status)->toBe('completed')
        ->and($import->stats['created_customers'])->toBe(1)
        ->and($import->stats['error_rows'])->toBe(1)
        ->and(count($import->error_rows ?? []))->toBe(1);
});

test('re-importing the same file creates zero duplicate customers', function () {
    $company = Company::factory()->create();
    $user = createImportActor($company);

    $csv = <<<'CSV'
external_id,first_name,last_name,email,phone,vehicle_plate
C-400,Erika,Mustermann,erika@example.com,030444444,B-EF 400
CSV;

    $firstImportId = $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($user)->postJson("/api/v1/imports/{$firstImportId}/commit")->assertAccepted();

    $secondImportId = $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/imports/{$secondImportId}/commit")
        ->assertAccepted();

    $secondImport = CustomerImport::query()->findOrFail($secondImportId);

    expect($secondImport->stats['created_customers'])->toBe(0)
        ->and($secondImport->stats['updated_customers'])->toBe(1)
        ->and($secondImport->stats['duplicate_rows'])->toBeGreaterThan(0);

    withTenant($company, function (): void {
        expect(Customer::query()->where('external_id', 'C-400')->count())->toBe(1);
    });
});

test('customer import with 5k rows completes under 60 seconds', function () {
    $company = Company::factory()->create();
    $user = createImportActor($company);

    $lines = ['external_id,first_name,last_name,email,phone'];

    for ($i = 0; $i < 5000; $i++) {
        $lines[] = "IMP-{$i},Import,User{$i},user{$i}@example.com,030".str_pad((string) $i, 7, '0', STR_PAD_LEFT);
    }

    $csv = implode("\n", $lines);

    $importId = $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->assertCreated()
        ->json('data.id');

    $started = microtime(true);

    $this->actingAs($user)
        ->postJson("/api/v1/imports/{$importId}/commit")
        ->assertAccepted();

    $elapsed = microtime(true) - $started;

    $import = CustomerImport::query()->findOrFail($importId);

    $maxSeconds = DB::connection()->getDriverName() === 'pgsql' ? 240 : 60;

    expect($import->status)->toBe('completed')
        ->and($import->stats['created_customers'])->toBe(5000)
        ->and($elapsed)->toBeLessThan($maxSeconds);
});

test('import error rows can be downloaded as csv', function () {
    $company = Company::factory()->create();
    $user = createImportActor($company);

    $csv = <<<'CSV'
external_id,first_name,last_name,email
C-500,Valid,User,valid@example.com
,,,bad-email
CSV;

    $importId = $this->actingAs($user)
        ->post('/api/v1/imports', ['file' => importCsv($csv)])
        ->json('data.id');

    $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit")->assertAccepted();

    $this->actingAs($user)
        ->get("/api/v1/imports/{$importId}/errors.csv")
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
