<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Well;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::firstOrCreate(
            ['code' => 'PHE-01'],
            ['name' => 'Pertamina Hulu Energi']
        );

        Well::firstOrCreate(['well_code' => 'WELL-001'], [
            'company_id' => $company->id,
            'name' => 'Sumur Active Alpha',
            'status' => 'active',
        ]);

        Well::firstOrCreate(['well_code' => 'WELL-002'], [
            'company_id' => $company->id,
            'name' => 'Sumur Inactive Beta',
            'status' => 'inactive',
        ]);
    }
}
