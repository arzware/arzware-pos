<?php

/*
| Database queries per page must not grow: sign-in page, dashboard and POS,
| with the café catalogue and one document of each kind.
| Budgets: tests/Arzware/golden/query-budget.json (recorded before the upgrade).
| A lower count passes; re-record deliberately after an improvement:
|   UPDATE_GOLDEN=1 php artisan test --filter=QueryBudget
*/

use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed());

it('does not add database queries to the sign-in page, dashboard or POS', function () {
    $this->actingAs(arzAdmin());
    $c = fxCafe();
    fxDocuments($c);

    $count = function (string $uri, bool $signedIn) {
        app('auth')->forgetGuards();
        $signedIn ? $this->actingAs(arzAdmin()) : null;
        // warm up once (first-request caches), then count
        $this->get($uri)->assertOk();
        $queries = 0;
        DB::listen(function () use (&$queries) { $queries++; });
        $this->get($uri)->assertOk();
        DB::flushQueryLog();

        return $queries;
    };

    $now = [
        'login' => $count('/login', false),
        'dashboard' => $count('/dashboard', true),
        'pos' => $count('/pos', true),
    ];

    $file = __DIR__.'/golden/query-budget.json';
    if (getenv('UPDATE_GOLDEN') === '1') {
        file_put_contents($file, json_encode($now, JSON_PRETTY_PRINT)."\n");
        $this->markTestIncomplete('Budget recorded: '.json_encode($now));
    }

    $budget = json_decode(file_get_contents($file), true);
    foreach ($budget as $page => $max) {
        expect($now[$page])->toBeLessThanOrEqual($max, "{$page}: {$now[$page]} queries, budget {$max}");
    }
});
