<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arzware POS ships English and Arabic only.
 * Removes the Hindi language row from existing installations; anything that
 * pointed at it is moved to English first (app_settings.language_id has a
 * foreign key to languages).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('languages')) {
            return;
        }

        $hindiIds = DB::table('languages')->where('code', 'hi')->pluck('id');
        if ($hindiIds->isEmpty()) {
            return;
        }

        $englishId = DB::table('languages')->where('code', 'en')->value('id');

        if ($englishId && Schema::hasColumn('app_settings', 'language_id')) {
            DB::table('app_settings')->whereIn('language_id', $hindiIds)->update(['language_id' => $englishId]);
        }

        foreach (['app_settings', 'company'] as $table) {
            if (Schema::hasColumn($table, 'language_code')) {
                $values = ['language_code' => 'en'];
                if (Schema::hasColumn($table, 'language_name')) {
                    $values['language_name'] = 'English';
                }
                DB::table($table)->where('language_code', 'hi')->update($values);
            }
        }

        DB::table('languages')->whereIn('id', $hindiIds)->delete();
    }

    public function down(): void
    {
        if (! Schema::hasTable('languages') || DB::table('languages')->where('code', 'hi')->exists()) {
            return;
        }

        DB::table('languages')->insert([
            'code' => 'hi',
            'name' => 'Hindi',
            'direction' => 'ltr',
            'emoji' => 'flag-icon-in',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
