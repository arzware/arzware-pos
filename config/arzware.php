<?php

/*
|--------------------------------------------------------------------------
| Arzware POS — product identity
|--------------------------------------------------------------------------
| Product-level branding, kept apart from each business's own identity
| (Settings → Company), which is what appears on invoices and receipts.
*/

return [

    'product_name' => 'Arzware POS',

    'positioning' => 'Integrated Point of Sale & Business Management System',

    'product_slogan' => 'Manage. Automate. Optimize. Scale.',

    'company_name' => 'Arzware',

    'company_slogan' => 'Modernize. Systemize. Scale.',

    'engineered_by' => 'Engineered by Arzware',

    'url' => 'https://arzware.net/',

    'support_email' => 'support@arzware.net',

    /*
    |--------------------------------------------------------------------------
    | Bundled brand assets (public/arzware/brand)
    |--------------------------------------------------------------------------
    | Used whenever an installation has not uploaded its own logo or favicon.
    */
    'assets' => [
        'mark' => 'arzware/brand/arzware-mark.png',
        'mark_on_dark' => 'arzware/brand/arzware-mark-on-dark.png',
        'logo' => 'arzware/brand/arzware-logo.png',
        'lockup_on_dark' => 'arzware/brand/arzware-lockup-horizontal-white.png',
        'favicon' => 'arzware/brand/favicon-32x32.png',
        'apple_touch_icon' => 'arzware/brand/apple-touch-icon.png',
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy colour overrides
    |--------------------------------------------------------------------------
    | Settings → Customize lets an admin force card-header, card-border and
    | heading colours. Those overrides bypass the design system (and the
    | seeded defaults painted every card header red), so they are off by
    | default. Set ARZWARE_ALLOW_COLOR_OVERRIDES=true to apply them again
    | (light theme only).
    */
    'allow_color_overrides' => (bool) env('ARZWARE_ALLOW_COLOR_OVERRIDES', false),

];
