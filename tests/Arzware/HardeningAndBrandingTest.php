<?php

/*
| Arzware POS regression tests for the December 2026 modernisation:
| branding, the security fixes and the brand migration command.
| Run: php artisan test --testsuite=Arzware
| The database is migrated once; each test runs in a rolled-back transaction.
| Needs a disposable database whose name ends in _testing (see phpunit.xml).
*/

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    // Fresh-installation reference data: admin, roles, permissions, settings, company.
    $this->seed();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});


it('shows Arzware POS on the sign-in page and no vendor or legacy branding', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)
        ->toContain('Arzware POS')
        ->toContain('arzware/css/arzware-theme.css')
        ->not->toContain('codecanyon.net')
        ->not->toContain('creatantech')
        ->not->toContain('DeltaApp')
        ->not->toContain('IMAA')
        ->not->toContain('unpkg.com')
        ->not->toContain('fonts.googleapis.com');
});

it('posts the sign-in form so credentials never end up in a URL', function () {
    $html = $this->get('/login')->getContent();

    expect($html)->toMatch('/<form[^>]+id="loginForm"[^>]+method="post"/');
});

it('keeps the migration endpoint away from anonymous visitors', function () {
    $this->get('/migrate/db')->assertRedirect('/login');
});

it('forbids migrations and database exports to users without the settings permission', function () {
    $cashier = arzUser(['sale.invoice.create', 'sale.invoice.view']);

    $this->actingAs($cashier)->get('/migrate/db')->assertForbidden();
    $this->actingAs($cashier)->post('/settings/database/backup')->assertForbidden();
});

it('serves the bundled Arzware favicon and mark when nothing was uploaded', function () {
    $this->get('/fevicon')->assertOk()->assertHeader('content-type', 'image/png');
    $this->get('/app/getimage')->assertOk()->assertHeader('content-type', 'image/png');
});

it('does not let a crafted file name escape the logo folder', function () {
    $this->get('/app/getimage/..%2F..%2F..%2F.env')->assertStatus(404);
    $this->get('/app/getimage/' . urlencode('..\\.env'))->assertOk()->assertHeader('content-type', 'image/png');
});

it('renders the back office with the business-function navigation for an admin', function () {
    $html = $this->actingAs(arzAdmin())->get('/dashboard')->assertOk()->getContent();

    foreach (['app.nav_workspace', 'app.nav_commercial', 'app.nav_supply_chain', 'app.nav_finance', 'app.nav_intelligence', 'app.nav_administration'] as $key) {
        expect($html)->toContain(__($key));
    }
    expect($html)->toContain('data-arz-palette')->not->toContain('delta.creatantech.com');
});

it('hides navigation sections a role cannot use', function () {
    $cashier = arzUser(['sale.invoice.create', 'sale.invoice.view', 'customer.view']);
    $html = $this->actingAs($cashier)->get('/dashboard')->assertOk()->getContent();

    expect($html)
        ->toContain(__('app.nav_commercial'))
        ->not->toContain('>'.__('app.nav_finance').'<')
        ->not->toContain('>'.__('app.nav_intelligence').'<')
        ->not->toContain('id="databaseSubmit"');
});

it('opens the POS terminal with a single saffron checkout action', function () {
    $html = $this->actingAs(arzAdmin())->get('/pos')->assertOk()->getContent();

    expect($html)->toContain('class="arz-pos"')
        ->and(substr_count($html, 'arz-btn-accent'))->toBe(1);
});

it('ignores legacy colour overrides unless they are explicitly enabled', function () {
    DB::table('customizations')->updateOrInsert(['key' => 'card_header_color'], ['value' => '#ff0000']);

    $html = $this->actingAs(arzAdmin())->get('/dashboard')->assertOk()->getContent();

    expect($html)->not->toContain('#ff0000');
});

it('reports legacy branding in a dry run and only writes with --apply', function () {
    DB::table('app_settings')->update(['application_name' => 'DeltaApp', 'footer_text' => 'Copyright© DeltaApp - 2024']);

    Artisan::call('arzware:brand');
    expect(DB::table('app_settings')->value('application_name'))->toBe('DeltaApp');

    Artisan::call('arzware:brand', ['--apply' => true]);
    expect(DB::table('app_settings')->value('application_name'))->toBe('Arzware POS')
        ->and(DB::table('app_settings')->value('footer_text'))->toContain('Engineered by Arzware');

    $this->artisan('arzware:brand', ['--apply' => true])
        ->expectsOutputToContain('Nothing to change.')
        ->assertSuccessful();
});

it('leaves a custom application name alone unless --force-name is given', function () {
    DB::table('app_settings')->update(['application_name' => 'Cedar Market']);

    Artisan::call('arzware:brand', ['--apply' => true]);
    expect(DB::table('app_settings')->value('application_name'))->toBe('Cedar Market');
});

it('never changes the business identity printed on invoices', function () {
    DB::table('company')->update(['name' => 'IMAA PlayLand']);

    $this->artisan('arzware:brand', ['--apply' => true, '--force-name' => true])
        ->expectsOutputToContain('review in Settings')
        ->assertSuccessful();

    expect(DB::table('company')->value('name'))->toBe('IMAA PlayLand');
});

it('requires a signed-in user to save the POS sorting preference', function () {
    $this->post('/pos/save-sorting-preference', ['sorting_preference' => 'a_to_z'])
        ->assertRedirect('/login');
});

it('ships English and Arabic only', function () {
    expect(DB::table('languages')->orderBy('id')->pluck('code', 'id')->all())->toBe([1 => 'en', 3 => 'ar'])
        ->and(is_dir(lang_path('hi')))->toBeFalse();

    $html = $this->get('/login')->assertOk()->getContent();
    expect($html)->toContain('Arabic')->not->toContain('Hindi');
});

it('removes Hindi from an existing installation and repoints its settings to English', function () {
    $hindiId = DB::table('languages')->insertGetId([
        'code' => 'hi', 'name' => 'Hindi', 'direction' => 'ltr', 'emoji' => 'flag-icon-in',
        'status' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('app_settings')->update(['language_id' => $hindiId]);

    (require database_path('migrations/2026_12_11_000001_remove_hindi_language.php'))->up();

    expect(DB::table('languages')->where('code', 'hi')->exists())->toBeFalse()
        ->and(DB::table('app_settings')->value('language_id'))->toBe(1);
});

it('falls back to English when a saved language is no longer installed', function () {
    // Same shape and encryption as the cookie LanguageController sets.
    $this->actingAs(User::where('username', 'admin')->firstOrFail())
        ->withCookie('language_data', json_encode(['language_code' => 'hi', 'language_flag' => 'flag-icon-in', 'direction' => 'ltr', 'emoji' => 'flag-icon-in']))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('lang="en"', false)
        ->assertDontSee('flag-icon-in', false)
        ->assertCookie('language_data');
});

it('keeps a saved Arabic choice', function () {
    $this->actingAs(User::where('username', 'admin')->firstOrFail())
        ->withCookie('language_data', json_encode(['language_code' => 'ar', 'language_flag' => 'flag-icon-ae', 'direction' => 'rtl', 'emoji' => 'flag-icon-ae']))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false);
});

it('renders the account pages one after another in the same process', function () {
    // Three views used to declare the same global function renderOptions():
    // rendering two of them in one PHP process was a fatal error.
    $this->actingAs(arzAdmin());

    foreach (['/account/group/create', '/account/create', '/report/account/balance-sheet', '/account/group/create'] as $uri) {
        $this->get($uri)->assertOk();
    }
});

it('produces the close-cash report as a PDF with mPDF', function () {
    $admin = arzAdmin();
    $id = DB::table('close_cash')->insertGetId([
        'opening_balance' => 100, 'today_income' => 250.5, 'total_income' => 350.5,
        'today_expenses' => 40, 'balance' => 310.5, 'created_by' => $admin->id,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get("/transaction/print/list-close-cash/{$id}/pdf")->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain("close-cash-{$id}.pdf")
        ->and(substr($response->getContent(), 0, 5))->toBe('%PDF-')
        // DomPDF cannot shape Arabic: no PDF may be produced with it
        ->and(file_get_contents(app_path('Http/Controllers/Transaction/CloseCashController.php')))->not->toContain('Barryvdh\\DomPDF')->not->toContain('Pdf::loadView');
});
