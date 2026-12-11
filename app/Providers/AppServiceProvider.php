<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;

use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\Items\Item;
use App\Models\Party\Party;
use App\Models\Party\PartyTransaction;
use App\Models\Twilio;
use App\Models\AppSettings;
use App\Models\SmtpSettings;
use App\Models\Purchase\PurchaseOrder;
use App\Models\Purchase\Purchase;
use App\Models\Purchase\PurchaseReturn;
use App\Models\Sale\SaleOrder;
use App\Models\Sale\Sale;
use App\Models\Sale\SaleReturn;
use App\Models\PaymentTransaction;
use App\Models\Items\ItemTransaction;
use App\Models\Expenses\Expense;
use App\Models\CashAdjustment;
use App\Models\StockTransfer;
use App\Observers\TwilioObserver;
use App\Services\GeneralDataService;
use App\Services\SmsService;
use Illuminate\Support\Facades\Route;
use App\Services\CacheService;
use App\Enums\App;
use App\Models\Party\PartyPayment;
use App\Models\Sale\Quotation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Telescope is a development dependency: register its provider only when
        // the package is present (`composer install --no-dev` leaves it out).
        if (class_exists(\Laravel\Telescope\TelescopeApplicationServiceProvider::class)) {
            $this->app->register(TelescopeServiceProvider::class);
        }

        if (config('app.installed')) {
            $this->app->singleton(GeneralDataService::class, function ($app) {
                return new GeneralDataService();
            });

            $this->app->singleton(SmsService::class, function ($app) {
                return new SmsService();
            });

            $this->app->singleton('site', function () {
                $appSettings = CacheService::get('appSetting');
                return [
                    'name'              => $appSettings?->application_name,
                    'colored_logo'      => $appSettings?->colored_logo,
                ];
            });

            // ✅ Check if the smtp_settings table exists before registering
            if (Schema::hasTable('smtp_settings')) {
                $this->app->singleton('smtp_settings', function () {
                    $smtpSettings = CacheService::get('smtpSettings');
                    return [
                        'host'       => $smtpSettings?->host,
                        'port'       => $smtpSettings?->port,
                        'username'   => $smtpSettings?->username,
                        'password'   => $smtpSettings?->password,
                        'encryption' => $smtpSettings?->encryption,
                    ];
                });
            }
        }
    }


    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.installed')) {
            // ✅ Only try resolving smtp_settings if the table exists and the binding is registered
            if (Schema::hasTable('smtp_settings') && $this->app->bound('smtp_settings')) {
                $smtpSettings = $this->app->make('smtp_settings');

                // Extract SMTP settings from the model
                $driver = "smtp";

                // Update mail configuration with retrieved settings
                config([
                    'mail.driver'     => $driver,
                    'mail.host'       => $smtpSettings['host'],
                    'mail.port'       => $smtpSettings['port'],
                    'mail.username'   => $smtpSettings['username'],
                    'mail.password'   => $smtpSettings['password'],
                    'mail.encryption' => $smtpSettings['encryption'],
                ]);
            }
        }

        /*
         * Legacy colour overrides (Settings → Customize).
         * Off by default: the Arzware design system owns these surfaces
         * (config/arzware.php, ARZWARE_ALLOW_COLOR_OVERRIDES).
         * This composer runs for every rendered view. It used to query the
         * database once per view (≈140 identical queries on the POS screen);
         * the values are now read once per request and only valid hex colours
         * reach the stylesheet.
         */
        if (config('arzware.allow_color_overrides')) {
            View::composer('*', function ($view) {
                $request = request();
                if (! $request->attributes->has('arzware.custom_colors')) {
                    try {
                        $colors = DB::table('customizations')
                            ->whereIn('key', [
                                'card_header_color',
                                'card_border_color',
                                'heading_color',
                            ])
                            ->pluck('value', 'key')
                            ->filter(fn ($value) => is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1)
                            ->all();
                    } catch (\Throwable $e) {
                        $colors = [];
                    }
                    $request->attributes->set('arzware.custom_colors', $colors);
                }

                $view->with('custom', $request->attributes->get('arzware.custom_colors'));
            });
        }

        Relation::morphMap([
            'Item Opening'              =>  Item::class,
            'Purchase Order'            =>  PurchaseOrder::class,
            'Purchase'                  =>  Purchase::class,
            'Purchase Return'           =>  PurchaseReturn::class,
            'Sale Order'                =>  SaleOrder::class,
            'Sale'                      =>  Sale::class,
            'Sale Return'               =>  SaleReturn::class,
            'Party Opening'             =>  Party::class,
            'Payment Transaction'       =>  PaymentTransaction::class,
            'Expense'                   =>  Expense::class,
            'Party Transaction'         =>  PartyTransaction::class,
            'Item Transaction'          =>  ItemTransaction::class,
            'Cash Adjustment'           =>  CashAdjustment::class,
            'Stock Transfer'            =>  StockTransfer::class,
            'Party Payment'             =>  PartyPayment::class,
            'Quotation'                 =>  Quotation::class,
        ]);
    }
}
