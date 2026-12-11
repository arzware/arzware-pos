<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AppSettings;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // LanguageSeeder inserts without explicit ids: look English up instead
        // of assuming it received id 1.
        $englishId = \Illuminate\Support\Facades\DB::table('languages')->where('code', 'en')->value('id') ?? 1;

        AppSettings::create([
            'application_name'  => 'Arzware POS',
            'footer_text'       => 'Arzware POS · Engineered by Arzware',
            'language_id'       => $englishId,
        ]);
    }
}
