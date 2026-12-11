<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Company;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Company::create([
            'id'                    => 1,
            'name'                  => 'My Business',
            'mobile'                => '',
            'email'                =>  'business@example.com',
            'address'               => '',
            'language_code'         => null,
            'language_name'         => null,
            'timezone'              => 'Asia/Beirut',
            'date_format'           => 'Y-m-d',
            'time_format'           => '24',
        ]);
    }
}
