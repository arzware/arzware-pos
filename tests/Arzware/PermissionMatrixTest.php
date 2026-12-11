<?php

/*
| Permission matrix: the HTTP status every role gets on every route.
|
| GET routes are requested as five actors: a guest, the Admin, a cashier, a
| stock clerk and a role with no permissions. Save endpoints (POST, PUT,
| PATCH, DELETE) are sent an empty form as a guest and as the role with no
| permissions: anything other than 401/403 there means the endpoint lets an
| unprivileged user reach its controller (docs/AUDIT.md F-29).
|
| Routes with side effects on GET (deletions, installer, updater, migrations,
| language and theme switches, logout, cache clearing) and the cache-clearing
| write endpoint are never called.
|
| The result must equal tests/Arzware/golden/permission-matrix.json.
| Re-record deliberately: UPDATE_GOLDEN=1 php artisan test --filter=PermissionMatrix
*/

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

beforeEach(fn () => $this->seed());

const MATRIX_UNSAFE_GET = '#(delete|re-open|^install|^update(/|$)|^migrate|language/switch|theme/switch|logout|clear_cache|^_debugbar|^telescope|^sanctum)#';

// Writes that act on the server rather than the database: clear_cache runs
// cache:clear, route:cache and view:cache from inside the request.
const MATRIX_UNSAFE_WRITE = '#clear_cache#';

function matrixActors(): array
{
    return [
        'guest' => null,
        'admin' => arzAdmin(),
        'cashier' => arzUser(['sale.invoice.create', 'sale.invoice.view', 'sale.invoice.edit', 'customer.view', 'customer.create', 'item.view', 'profile.edit'], 'Cashier'),
        'clerk' => arzUser(['item.view', 'item.create', 'item.edit', 'purchase.bill.view', 'purchase.bill.create', 'supplier.view', 'stock_transfer.view', 'warehouse.view'], 'Stock clerk'),
        'nobody' => arzUser([], 'No permissions'),
    ];
}

function matrixUri(string $uri, array $ids): string
{
    return preg_replace_callback('/\{(\w+)(\?)?\}/', function ($m) use ($uri, $ids) {
        [$all, $param, $optional] = [$m[0], $m[1], $m[2] ?? ''];
        if ($optional) {
            return '';
        }
        $isPurchase = str_contains($uri, 'purchase');
        $value = match (true) {
            $param === 'invoiceFormat' => 'format-1',
            $param === 'token' => 'test-token',
            $param === 'hash' => sha1('none'),
            $param === 'partyType' => 'customer',
            $param === 'partyId' => $isPurchase ? $ids['supplier'] : $ids['customer'],
            // receipts of one payment take the payment's id
            preg_match('#^payment/sale-invoice/(print|pdf)/#', $uri) === 1 => $ids['payment_sale'],
            preg_match('#^payment/sale-return/(print|pdf)/#', $uri) === 1 => $ids['payment_sale_return'],
            preg_match('#^payment/purchase-bill/(print|pdf)/#', $uri) === 1 => $ids['payment_purchase'],
            preg_match('#^payment/purchase-return/(print|pdf)/#', $uri) === 1 => $ids['payment_purchase_return'],
            // conversions take the source document
            $uri === 'sale/return/convert/{id}' => $ids['sale'],
            $uri === 'purchase/return/convert/{id}' => $ids['purchase'],
            str_contains($uri, 'convert') => 999999, // from orders and quotations: none in the fixtures
            str_starts_with($uri, 'party/payment-receipt') => 999999, // no party payments in the fixtures
            preg_match('#sale[/-]return#', $uri) === 1 => $ids['sale_return'],
            preg_match('#purchase[/-]return#', $uri) === 1 => $ids['purchase_return'],
            preg_match('#(sale[/-]invoice)#', $uri) === 1 => $ids['sale'],
            preg_match('#(purchase[/-]bill)#', $uri) === 1 => $ids['purchase'],
            str_starts_with($uri, 'supplier') => $ids['supplier'],
            preg_match('#^(customer|party)#', $uri) === 1 => $ids['customer'],
            str_starts_with($uri, 'item/category') => $ids['category'],
            preg_match('#^item/(edit|transaction)/#', $uri) === 1 => $ids['item'],
            preg_match('#^tax/#', $uri) === 1 => $ids['tax'],
            preg_match('#^warehouse/#', $uri) === 1 => $ids['warehouse'],
            preg_match('#^unit/#', $uri) === 1 => $ids['unit'],
            str_starts_with($uri, 'payment-type') => $ids['payment_type'],
            str_starts_with($uri, 'currency') => $ids['currency'],
            str_starts_with($uri, 'users') => $ids['user'],
            str_starts_with($uri, 'role-and-permission/role') => $ids['role'],
            str_starts_with($uri, 'language') => 1,
            default => 999999, // no matching record: records the not-found behaviour
        };

        return (string) $value;
    }, $uri);
}

function matrixRequest(string $method, string $uri, ?User $actor): int
{
    // Every real request starts in a fresh process. In one test process,
    // middleware such as auth:sanctum switches the default guard for good
    // (AuthManager::shouldUse), so reset it before each request.
    config(['auth.defaults.guard' => 'web']);
    app('auth')->forgetGuards();
    app('auth')->shouldUse('web');
    // Signed in through the session, as a browser is: a guard created later
    // in the request finds the user again (actingAs() keeps it on one guard
    // instance only).
    test()->flushSession();
    if ($actor) {
        test()->withSession([app('auth')->guard('web')->getName() => $actor->getAuthIdentifier()]);
    }
    $headers = $method === 'GET' ? [] : ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'];
    $_POST = [];

    return test()->call($method, '/'.ltrim($uri, '/'), [], [], [], $headers)->baseResponse->getStatusCode();
}

it('gives every role the same answer on every route', function () {
    $this->actingAs(arzAdmin());
    $c = fxCafe();
    $docs = fxDocuments($c);
    $ref = fxRef();
    $actors = matrixActors();
    $paymentOf = fn (int $documentId, string $type) => (int) DB::table('payment_transactions')
        ->where('transaction_id', $documentId)
        ->whereRaw("REPLACE(transaction_type, ' ', '') LIKE ?", ['%'.$type])
        ->value('id');
    $ids = $docs + [
        'payment_sale' => $paymentOf($docs['sale'], 'Sale'),
        'payment_sale_return' => $paymentOf($docs['sale_return'], 'SaleReturn'),
        'payment_purchase' => $paymentOf($docs['purchase'], 'Purchase'),
        'payment_purchase_return' => $paymentOf($docs['purchase_return'], 'PurchaseReturn'),
        'item' => $c['beans'], 'customer' => $c['office'], 'supplier' => $c['supplier'], 'tax' => $c['vat'],
        'warehouse' => $ref['warehouse'], 'unit' => $ref['pieces'], 'payment_type' => $ref['cash'],
        'currency' => $ref['currency'], 'category' => $ref['category'],
        'user' => $actors['cashier']->id, 'role' => $actors['cashier']->role_id,
    ];

    $matrix = [];
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $methods = array_values(array_diff($route->methods(), ['HEAD']));
        $method = $methods[0];
        $uri = $route->uri();
        $key = implode('|', $methods).' '.$uri;

        if ($method === 'GET') {
            if (preg_match(MATRIX_UNSAFE_GET, $uri)) {
                $matrix[$key] = 'not called (side effects on GET)';
                continue;
            }
            foreach ($actors as $name => $actor) {
                $matrix[$key][$name] = matrixRequest('GET', matrixUri($uri, $ids), $actor);
            }
        } else {
            if (preg_match(MATRIX_UNSAFE_WRITE, $uri)) {
                $matrix[$key] = 'not called (rewrites server caches)';
                continue;
            }
            foreach (['guest', 'nobody'] as $name) {
                $matrix[$key][$name] = matrixRequest($method, matrixUri($uri, $ids), $actors[$name]);
            }
        }
    }
    ksort($matrix);

    $file = __DIR__.'/golden/permission-matrix.json';
    $json = json_encode($matrix, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
    if (getenv('UPDATE_GOLDEN') === '1') {
        file_put_contents($file, $json);
        $this->markTestIncomplete('Golden file recorded: tests/Arzware/golden/permission-matrix.json');
    }

    $before = json_decode(file_get_contents($file), true);
    $diff = [];
    foreach (array_unique(array_merge(array_keys($before), array_keys($matrix))) as $k) {
        if (($before[$k] ?? null) !== ($matrix[$k] ?? null)) {
            $diff[] = $k.': '.json_encode($before[$k] ?? 'absent').' -> '.json_encode($matrix[$k] ?? 'absent');
        }
    }
    expect($diff)->toBe([], "Permission matrix differs from the golden file:\n".implode("\n", $diff));
});
