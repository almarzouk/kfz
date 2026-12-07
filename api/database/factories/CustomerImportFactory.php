<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CustomerImport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerImport> */
class CustomerImportFactory extends Factory
{
    protected $model = CustomerImport::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'created_by' => User::factory(),
            'original_filename' => 'import.csv',
            'stored_path' => 'imports/test.csv',
            'file_hash' => hash('sha256', 'fixture'),
            'status' => CustomerImport::STATUS_UPLOADED,
            'mapping' => [],
            'total_rows' => 0,
        ];
    }
}
