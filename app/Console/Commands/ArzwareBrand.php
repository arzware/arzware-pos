<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Replace legacy product branding stored in the database (application name,
 * footer, uploaded logos) with Arzware POS.
 *
 * Product branding lives in `app_settings`. The business identity in
 * `company` (name, logo, tax details on invoices) belongs to the business
 * using the system: it is reported, never changed.
 *
 *   php artisan arzware:brand            dry run, shows what would change
 *   php artisan arzware:brand --apply    writes, after saving a JSON backup
 */
class ArzwareBrand extends Command
{
    protected $signature = 'arzware:brand
                            {--apply : Write the changes (without it, nothing is written)}
                            {--force-name : Also replace an application name that is not a known legacy name}';

    protected $description = 'Replace legacy product branding (DeltaApp, IMAA, Laravel defaults) in app settings with Arzware POS';

    /** Lower-case fragments that identify legacy product branding. */
    private const LEGACY_MARKERS = ['deltaapp', 'delta app', 'delta pos', 'imaa', 'laravel', 'creatantech', 'codecanyon'];

    public function handle(): int
    {
        if (! Schema::hasTable('app_settings')) {
            $this->error('The app_settings table does not exist. Is the application installed?');

            return self::FAILURE;
        }

        $row = DB::table('app_settings')->orderBy('id')->first();
        if (! $row) {
            $this->warn('No app_settings row found: nothing to rebrand.');

            return self::SUCCESS;
        }

        $product = config('arzware.product_name', 'Arzware POS');
        $footer = $product.' · '.config('arzware.engineered_by', 'Engineered by Arzware');

        $name = trim((string) ($row->application_name ?? ''));
        $nameIsLegacy = $name === '' || $this->isLegacy($name);
        $footerIsLegacy = $this->isLegacy((string) ($row->footer_text ?? '')) || trim((string) ($row->footer_text ?? '')) === '';

        $changes = [];
        if ($nameIsLegacy || $this->option('force-name')) {
            if ($name !== $product) {
                $changes['application_name'] = $product;
            }
            // Logos and favicon uploaded under the legacy brand are detached, so
            // the bundled Arzware assets are served instead. Files stay on disk.
            foreach (['colored_logo', 'light_logo', 'fevicon'] as $column) {
                if (property_exists($row, $column) && ! empty($row->{$column})) {
                    $changes[$column] = null;
                }
            }
        }
        if ($footerIsLegacy && ($row->footer_text ?? null) !== $footer) {
            $changes['footer_text'] = $footer;
        }

        $this->line('');
        $this->info('Product branding (app_settings)');
        $rows = [];
        foreach (['application_name', 'footer_text', 'colored_logo', 'light_logo', 'fevicon'] as $column) {
            if (! property_exists($row, $column)) {
                continue;
            }
            $current = $row->{$column};
            $rows[] = [
                $column,
                $current === null || $current === '' ? '—' : (string) $current,
                array_key_exists($column, $changes) ? ($changes[$column] ?? '— (bundled Arzware asset)') : 'unchanged',
            ];
        }
        $this->table(['Field', 'Current', 'After'], $rows);

        if (! $nameIsLegacy && ! $this->option('force-name')) {
            $this->comment("The application name \"{$name}\" is not a known legacy name, so it was left as is. Use --force-name to replace it.");
        }

        $this->reportCompany();

        if (empty($changes)) {
            $this->info('Nothing to change.');

            return self::SUCCESS;
        }

        if (! $this->option('apply')) {
            $this->warn('Dry run: nothing was written. Re-run with --apply to make these changes.');

            return self::SUCCESS;
        }

        $backup = 'arzware-brand-backup-'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($backup, json_encode([
            'table' => 'app_settings',
            'id' => $row->id,
            'before' => array_intersect_key((array) $row, $changes),
            'after' => $changes,
            'at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        DB::table('app_settings')->where('id', $row->id)->update($changes + ['updated_at' => now()]);
        Cache::forget('appSetting');

        $this->info('Branding updated. Previous values saved to storage/app/'.$backup);

        return self::SUCCESS;
    }

    private function isLegacy(string $value): bool
    {
        $value = mb_strtolower($value);
        foreach (self::LEGACY_MARKERS as $marker) {
            if (str_contains($value, $marker)) {
                return true;
            }
        }

        return false;
    }

    /** The business identity is reported so it can be reviewed, never modified here. */
    private function reportCompany(): void
    {
        if (! Schema::hasTable('company')) {
            return;
        }
        $company = DB::table('company')->orderBy('id')->first();
        if (! $company) {
            return;
        }
        $fields = array_filter([
            'name' => $company->name ?? null,
            'email' => $company->email ?? null,
            'address' => $company->address ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $flagged = array_filter($fields, fn ($v) => $this->isLegacy((string) $v));

        $this->line('');
        $this->info('Business identity (company — printed on invoices, not changed by this command)');
        $this->table(['Field', 'Value', 'Note'], collect($fields)->map(fn ($v, $k) => [
            $k,
            (string) $v,
            array_key_exists($k, $flagged) ? 'mentions a legacy brand: review in Settings → Company' : '',
        ])->values()->all());
    }
}
