<?php

/*
| Business fixtures created through the product's own HTTP endpoints, so the
| same validation and services run as in the browser. Used by the money
| regression tests and the permission matrix.
*/

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * Send a form the way the browser does: form-encoded over AJAX, expecting JSON.
 * (Controllers hand data to their services through $request->request->add(),
 * which only works for form input, and some form requests read $_POST
 * directly, which Laravel's test client does not fill.)
 */
function fxPost(string $method, string $uri, array $payload, int $expectedStatus = 200): TestResponse
{
    $_POST = $payload;
    try {
        $response = test()->call($method, $uri, $payload, [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
    } finally {
        $_POST = [];
    }
    if ($response->status() !== $expectedStatus) {
        throw new RuntimeException("{$method} {$uri} answered {$response->status()}: ".mb_substr($response->getContent(), 0, 600));
    }

    return $response;
}

function fxToday(): string
{
    return now()->format('Y-m-d');
}

/**
 * Seeded reference ids, looked up by name: every test seeds again inside a
 * rolled-back transaction and auto-increment values are not reset.
 *
 * @return array{currency:int, warehouse:int, pieces:int, category:int, cash:int, cheque:int}
 */
function fxRef(): array
{
    return [
        'currency' => (int) DB::table('currencies')->where('code', 'USD')->value('id'),
        'warehouse' => (int) DB::table('warehouses')->where('name', 'Main')->value('id'),
        'pieces' => (int) DB::table('units')->where('name', 'Pieces')->value('id'),
        'category' => (int) DB::table('item_categories')->where('name', 'General')->value('id'),
        'cash' => (int) DB::table('payment_types')->where('name', 'Cash')->value('id'),
        'cheque' => (int) DB::table('payment_types')->where('name', 'Cheque')->value('id'),
    ];
}

function fxTax(string $name, string $rate): int
{
    return fxPost('POST', '/tax/store', ['name' => $name, 'rate' => $rate, 'status' => 1])->json('data.id');
}

function fxParty(string $type, string $firstName, string $lastName = ''): int
{
    fxPost('POST', '/party/store', [
        'operation' => 'save', 'party_type' => $type, 'first_name' => $firstName, 'last_name' => $lastName,
        'status' => 1, 'transaction_date' => fxToday(), 'opening_balance' => 0,
        'is_set_credit_limit' => 0, 'currency_id' => fxRef()['currency'],
    ]);

    return (int) DB::table('parties')->where('party_type', $type)->where('first_name', $firstName)->value('id');
}

/**
 * A regular (untracked) item with opening stock in the Main warehouse, unit Pieces.
 */
function fxItem(string $code, string $name, string $salePrice, string $purchasePrice, string $openingQty, int $taxId, int $priceWithTax = 0): int
{
    $ref = fxRef();
    fxPost('POST', '/item/store', [
        'operation' => 'save', 'is_service' => 0, 'item_code' => $code, 'name' => $name,
        'item_category_id' => $ref['category'], 'brand_id' => null, 'base_unit_id' => $ref['pieces'], 'secondary_unit_id' => $ref['pieces'],
        'conversion_rate' => 1, 'description' => null, 'status' => 1, 'hsn' => null, 'sku' => null,
        'sale_price' => $salePrice, 'is_sale_price_with_tax' => $priceWithTax,
        'sale_price_discount' => 0, 'sale_price_discount_type' => 'percentage',
        'purchase_price' => $purchasePrice, 'is_purchase_price_with_tax' => $priceWithTax,
        'tax_id' => $taxId, 'wholesale_price' => null, 'is_wholesale_price_with_tax' => 0,
        'profit_margin' => null, 'mrp' => 0, 'msp' => null,
        'tracking_type' => 'regular', 'warehouse_id' => $ref['warehouse'], 'transaction_date' => fxToday(),
        'opening_quantity' => $openingQty, 'stock_entry_price' => $purchasePrice, 'min_stock' => 5,
        'item_location' => null, 'serial_number_json' => null, 'batch_details_json' => null,
    ]);

    return (int) DB::table('items')->where('item_code', $code)->value('id');
}

/**
 * Line and payment arrays in the shape the sale, purchase and return forms post.
 *
 * @param  array<int, array{item:int, qty:string, price:string, discount:string, discount_type:string, discount_amount:string, tax:int, tax_type:string, tax_amount:string, total:string}>  $lines
 * @param  array<int, array{amount:string, type:int, note?:string}>  $payments
 */
function fxRows(array $lines, array $payments, string $priceField): array
{
    $ref = fxRef();
    $rows = ['row_count' => count($lines), 'row_count_payments' => count($payments)];
    foreach ($lines as $i => $l) {
        $rows['item_id'][$i] = $l['item'];
        $rows['warehouse_id'][$i] = $ref['warehouse'];
        $rows['description'][$i] = null;
        $rows['quantity'][$i] = $l['qty'];
        $rows['unit_id'][$i] = $ref['pieces'];
        $rows[$priceField][$i] = $l['price'];
        $rows['mrp'][$i] = 0;
        $rows['discount'][$i] = $l['discount'];
        $rows['discount_type'][$i] = $l['discount_type'];
        $rows['discount_amount'][$i] = $l['discount_amount'];
        $rows['tax_id'][$i] = $l['tax'];
        $rows['tax_type'][$i] = $l['tax_type'];
        $rows['tax_amount'][$i] = $l['tax_amount'];
        $rows['total'][$i] = $l['total'];
    }
    foreach ($payments as $i => $p) {
        $rows['payment_amount'][$i] = $p['amount'];
        // 'type' is 1 for cash and 2 for cheque, mapped to the seeded ids
        $rows['payment_type_id'][$i] = $p['type'] === 2 ? $ref['cheque'] : $ref['cash'];
        $rows['payment_note'][$i] = $p['note'] ?? null;
    }

    return $rows;
}

/**
 * A café catalogue: VAT 11 %, a supplier, two customers, three items with opening stock.
 *
 * @return array{vat:int, supplier:int, customer:int, office:int, beans:int, milk:int, croissant:int}
 */
function fxCafe(): array
{
    $vat = fxTax('VAT 11%', '11');

    return [
        'vat' => $vat,
        'supplier' => fxParty('supplier', 'Bekaa', 'Roasters'),
        'customer' => fxParty('customer', 'Walk-in', 'Customer'),
        'office' => fxParty('customer', 'Hamra', 'Office'),
        'beans' => fxItem('BEANS', 'Coffee beans 1kg', '25.00', '15.00', '10', $vat),
        'milk' => fxItem('MILK', 'Milk 1L', '2.00', '1.20', '40', $vat),
        'croissant' => fxItem('CROI', 'Croissant', '2.50', '0.90', '24', $vat),
    ];
}

/**
 * One document of each kind (purchase bill, sale, sale return, purchase return)
 * so routes that take an {id} reach a real record.
 *
 * @return array{purchase:int, sale:int, sale_return:int, purchase_return:int}
 */
function fxDocuments(array $c): array
{
    $line = fn (int $item, string $price, string $total) => ['item' => $item, 'qty' => '1', 'price' => $price, 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => number_format((float) $total - (float) $price, 2, '.', ''), 'total' => $total];
    $head = fn (string $dateField, string $prefix, int $party, string $total) => ['operation' => 'save', 'party_id' => $party, $dateField => fxToday(), 'prefix_code' => $prefix, 'count_id' => 1, 'reference_no' => null, 'note' => null, 'round_off' => '0', 'grand_total' => $total];

    fxPost('POST', '/purchase/bill/store', $head('purchase_date', 'PB/', $c['supplier'], '16.65') + ['shipping_charge' => '0'] + fxRows([$line($c['beans'], '15.00', '16.65')], [['amount' => '16.65', 'type' => 1]], 'purchase_price'));
    fxPost('POST', '/sale/invoice/store', $head('sale_date', 'SL/', $c['office'], '27.75') + fxRows([$line($c['beans'], '25.00', '27.75')], [['amount' => '27.75', 'type' => 1]], 'sale_price'));
    fxPost('POST', '/sale/return/store', $head('return_date', 'SR/', $c['office'], '27.75') + fxRows([$line($c['beans'], '25.00', '27.75')], [['amount' => '27.75', 'type' => 1]], 'sale_price'));
    fxPost('POST', '/purchase/return/store', $head('return_date', 'PR/', $c['supplier'], '1.33') + fxRows([$line($c['milk'], '1.20', '1.33')], [['amount' => '1.33', 'type' => 1]], 'purchase_price'));

    return [
        'purchase' => (int) DB::table('purchases')->value('id'),
        'sale' => (int) DB::table('sales')->value('id'),
        'sale_return' => (int) DB::table('sale_return')->value('id'),
        'purchase_return' => (int) DB::table('purchase_return')->value('id'),
    ];
}
