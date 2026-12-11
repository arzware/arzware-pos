<?php

/*
| Money regression (characterisation) tests.
|
| Each scenario drives the product's real endpoints (purchases, sales, POS,
| edits, returns), then takes a snapshot of everything money and stock touch:
| document totals, line amounts, payments, stock per warehouse, item stock,
| party balances and account entries. The snapshot must equal the golden file
| recorded on the code before the upgrade, string for string (decimals are
| compared exactly as the database stores them).
|
| Golden files: tests/Arzware/golden/money-*.json
| Re-record deliberately (never to make a red test green without a reason):
|   UPDATE_GOLDEN=1 php artisan test --filter=MoneyRegression
|
| These tests pin current behaviour, including behaviour recorded as a defect
| (F-06: line totals and grand totals are taken from the browser).
*/

use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed();
    $this->actingAs(arzAdmin());
    $this->cafe = fxCafe();
});

function moneySnapshot(): array
{
    $names = [
        'item' => DB::table('items')->pluck('item_code', 'id'),
        'party' => DB::table('parties')->get()->mapWithKeys(fn ($p) => [$p->id => "{$p->party_type}:{$p->first_name} {$p->last_name}"]),
        'warehouse' => DB::table('warehouses')->pluck('name', 'id'),
        'payment_type' => DB::table('payment_types')->pluck('name', 'id'),
        'tax' => DB::table('taxes')->pluck('name', 'id'),
        'account' => DB::table('accounts')->pluck('name', 'id'),
    ];
    $documents = [
        'Sale' => ['sales', 'sale_code', 'sale_date'],
        'Purchase' => ['purchases', 'purchase_code', 'purchase_date'],
        'SaleReturn' => ['sale_return', 'return_code', 'return_date'],
        'PurchaseReturn' => ['purchase_return', 'return_code', 'return_date'],
    ];
    $owner = function (?string $type, $id) use ($documents) {
        if (! $type) {
            return null;
        }
        // Morph names are class names or aliases such as "Sale Return".
        $base = str_replace(' ', '', class_basename($type));
        if (isset($documents[$base])) {
            [$table, $code] = $documents[$base];

            return $base.':'.DB::table($table)->where('id', $id)->value($code);
        }
        if ($base === 'Item') {
            return 'Item:'.DB::table('items')->where('id', $id)->value('item_code');
        }
        if ($base === 'Party') {
            return 'Party:'.DB::table('parties')->where('id', $id)->value('first_name');
        }

        return $base;
    };

    $snap = [];
    foreach ($documents as $base => [$table, $code, $date]) {
        $snap['documents'][$base] = DB::table($table)->orderBy($code)->get()->map(fn ($d) => [
            'code' => $d->{$code}, 'party' => $names['party'][$d->party_id] ?? null,
            'round_off' => $d->round_off, 'grand_total' => $d->grand_total, 'paid_amount' => $d->paid_amount,
            'exchange_rate' => $d->exchange_rate,
        ] + ($table === 'sales' ? ['invoice_status' => $d->invoice_status] : [])
          + ($table === 'purchases' ? ['shipping_charge' => $d->shipping_charge] : []))->all();
    }

    $snap['item_lines'] = DB::table('item_transactions')->orderBy('id')->get()->map(fn ($t) => [
        'document' => $owner($t->transaction_type, $t->transaction_id), 'unique_code' => $t->unique_code,
        'item' => $names['item'][$t->item_id] ?? null, 'warehouse' => $names['warehouse'][$t->warehouse_id] ?? null,
        'quantity' => $t->quantity, 'unit_price' => $t->unit_price, 'mrp' => $t->mrp,
        'discount' => $t->discount, 'discount_type' => $t->discount_type, 'discount_amount' => $t->discount_amount,
        'tax' => $names['tax'][$t->tax_id] ?? null, 'tax_type' => $t->tax_type, 'tax_amount' => $t->tax_amount,
        'charge_amount' => $t->charge_amount, 'total' => $t->total,
    ])->all();

    $snap['payments'] = DB::table('payment_transactions')->orderBy('id')->get()->map(fn ($p) => [
        'document' => $owner($p->transaction_type, $p->transaction_id), 'amount' => $p->amount,
        'payment_type' => $names['payment_type'][$p->payment_type_id] ?? null,
        'from' => $p->payment_from_unique_code, 'note' => $p->note,
    ])->all();

    $snap['stock'] = DB::table('item_general_quantities')->orderBy('item_id')->orderBy('warehouse_id')->get()
        ->map(fn ($q) => ['item' => $names['item'][$q->item_id] ?? null, 'warehouse' => $names['warehouse'][$q->warehouse_id] ?? null, 'quantity' => $q->quantity])->all();

    $snap['items'] = DB::table('items')->orderBy('item_code')->get()
        ->map(fn ($i) => ['item' => $i->item_code, 'current_stock' => $i->current_stock, 'sale_price' => $i->sale_price, 'purchase_price' => $i->purchase_price])->all();

    $snap['parties'] = DB::table('parties')->orderBy('party_type')->orderBy('first_name')->get()
        ->map(fn ($p) => ['party' => $names['party'][$p->id], 'to_pay' => $p->to_pay, 'to_receive' => $p->to_receive])->all();

    $snap['accounts'] = DB::table('account_transactions')->get()
        ->groupBy(fn ($a) => ($names['account'][$a->account_id] ?? $a->account_id).' / '.class_basename((string) $a->transaction_type))
        ->map(fn ($rows) => ['entries' => $rows->count(), 'debit' => number_format($rows->sum('debit_amount'), 4, '.', ''), 'credit' => number_format($rows->sum('credit_amount'), 4, '.', '')])
        ->sortKeys()->all();

    return $snap;
}

function assertMatchesGolden(string $name, array $snapshot): void
{
    $file = __DIR__."/golden/money-{$name}.json";
    $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

    if (getenv('UPDATE_GOLDEN') === '1') {
        @mkdir(dirname($file), 0775, true);
        file_put_contents($file, $json);
        test()->markTestIncomplete("Golden file recorded: tests/Arzware/golden/money-{$name}.json");
    }

    expect(file_exists($file))->toBeTrue("Missing golden file money-{$name}.json (record it on the pre-upgrade code with UPDATE_GOLDEN=1)");
    expect($json)->toBe(file_get_contents($file));
}

it('records opening stock and a purchase bill with discounts, tax and two payments', function () {
    $c = $this->cafe;
    // Beans: 20 x 15.00 = 300.00, 10 % = 30.00, VAT on 270.00 = 29.70 -> 299.70
    // Milk:  30 x 1.20  = 36.00, fixed 2.00, VAT on 34.00 = 3.74      -> 37.74
    fxPost('POST', '/purchase/bill/store', [
        'operation' => 'save', 'party_id' => $c['supplier'], 'purchase_date' => fxToday(),
        'prefix_code' => 'PB/', 'count_id' => 1, 'reference_no' => 'INV-2207', 'note' => null,
        'round_off' => '0', 'grand_total' => '337.44', 'shipping_charge' => '0',
    ] + fxRows([
        ['item' => $c['beans'], 'qty' => '20', 'price' => '15.00', 'discount' => '10', 'discount_type' => 'percentage', 'discount_amount' => '30.00', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '29.70', 'total' => '299.70'],
        ['item' => $c['milk'], 'qty' => '30', 'price' => '1.20', 'discount' => '2', 'discount_type' => 'fixed', 'discount_amount' => '2.00', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '3.74', 'total' => '37.74'],
    ], [
        ['amount' => '200.00', 'type' => 1, 'note' => 'cash on delivery'],
        ['amount' => '100.50', 'type' => 2, 'note' => 'cheque 0042'],
    ], 'purchase_price'));

    assertMatchesGolden('purchase-bill', moneySnapshot());
});

function moneyBackOfficeSale(array $c, int $countId = 1, array $payments = [['amount' => '50.00', 'type' => 1, 'note' => 'deposit']]): void
{
    // Beans: 3 x 25.00 = 75.00, 5 % = 3.75, VAT on 71.25 = 7.84 -> 79.09
    // Croissant: 12 x 2.50 = 30.00, VAT 3.30 -> 33.30; 112.39 rounded down by 0.39
    fxPost('POST', '/sale/invoice/store', [
        'operation' => 'save', 'party_id' => $c['office'], 'sale_date' => fxToday(),
        'prefix_code' => 'SL/', 'count_id' => $countId, 'reference_no' => 'PO-77', 'note' => null,
        'round_off' => '-0.39', 'grand_total' => '112.00',
    ] + fxRows([
        ['item' => $c['beans'], 'qty' => '3', 'price' => '25.00', 'discount' => '5', 'discount_type' => 'percentage', 'discount_amount' => '3.75', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '7.84', 'total' => '79.09'],
        ['item' => $c['croissant'], 'qty' => '12', 'price' => '2.50', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '3.30', 'total' => '33.30'],
    ], $payments, 'sale_price'));
}

it('records a back-office sale with line discounts, tax, round-off and a part payment', function () {
    moneyBackOfficeSale($this->cafe);

    assertMatchesGolden('sale-back-office', moneySnapshot());
});

it('caps a POS cash payment at the total and records the sale as finished', function () {
    $c = $this->cafe;
    // Milk: 2 x 2.00 = 4.00 + VAT 0.44 = 4.44; Croissant: 3 x 2.50 = 7.50 + VAT 0.83 = 8.33 -> 12.77
    // The customer hands over 20.00; the change is not a payment.
    fxPost('POST', '/sale/invoice/store', [
        'operation' => 'save', 'is_pos_form' => 'true', 'invoice_status' => 'finished',
        'party_id' => $c['customer'], 'sale_date' => fxToday(), 'prefix_code' => 'SL/', 'count_id' => 1,
        'reference_no' => null, 'note' => null, 'round_off' => '0', 'grand_total' => '12.77',
    ] + fxRows([
        ['item' => $c['milk'], 'qty' => '2', 'price' => '2.00', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '0.44', 'total' => '4.44'],
        ['item' => $c['croissant'], 'qty' => '3', 'price' => '2.50', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '0.83', 'total' => '8.33'],
    ], [
        ['amount' => '20.00', 'type' => 1],
        ['amount' => '0', 'type' => 2],
    ], 'sale_price'));

    assertMatchesGolden('sale-pos-cash', moneySnapshot());
});

it('stores a held POS order as pending, with its stock movement and no payment', function () {
    $c = $this->cafe;
    fxPost('POST', '/sale/invoice/store', [
        'operation' => 'save', 'is_pos_form' => 'true', 'invoice_status' => 'pending',
        'party_id' => $c['customer'], 'sale_date' => fxToday(), 'prefix_code' => 'SL/', 'count_id' => 1,
        'reference_no' => null, 'note' => 'table 4', 'round_off' => '0', 'grand_total' => '27.75',
    ] + fxRows([
        ['item' => $c['beans'], 'qty' => '1', 'price' => '25.00', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '2.75', 'total' => '27.75'],
    ], [
        ['amount' => '0', 'type' => 1],
        ['amount' => '0', 'type' => 2],
    ], 'sale_price'));

    assertMatchesGolden('sale-pos-held', moneySnapshot());
});

it('moves stock when a sale is edited and keeps its payments', function () {
    $c = $this->cafe;
    moneyBackOfficeSale($c);
    $saleId = (int) DB::table('sales')->where('sale_code', 'SL/1')->value('id');

    // Beans 3 -> 5: 125.00, 5 % = 6.25, VAT on 118.75 = 13.06 -> 131.81; croissants unchanged 33.30
    fxPost('PUT', '/sale/invoice/update', [
        'operation' => 'update', 'sale_id' => $saleId, 'party_id' => $c['office'], 'sale_date' => fxToday(),
        'prefix_code' => 'SL/', 'count_id' => 1, 'reference_no' => 'PO-77', 'note' => 'five bags',
        'round_off' => '-0.11', 'grand_total' => '165.00',
    ] + fxRows([
        ['item' => $c['beans'], 'qty' => '5', 'price' => '25.00', 'discount' => '5', 'discount_type' => 'percentage', 'discount_amount' => '6.25', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '13.06', 'total' => '131.81'],
        ['item' => $c['croissant'], 'qty' => '12', 'price' => '2.50', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '3.30', 'total' => '33.30'],
    ], [], 'sale_price'));

    assertMatchesGolden('sale-edited', moneySnapshot());
});

it('puts stock back and records the refund on a sale return', function () {
    $c = $this->cafe;
    moneyBackOfficeSale($c);

    // One bag back: 25.00, 5 % = 1.25, VAT on 23.75 = 2.61 -> 26.36, refunded in cash
    fxPost('POST', '/sale/return/store', [
        'operation' => 'save', 'party_id' => $c['office'], 'return_date' => fxToday(),
        'prefix_code' => 'SR/', 'count_id' => 1, 'reference_no' => 'SL/1', 'note' => 'damaged bag',
        'round_off' => '0', 'grand_total' => '26.36',
    ] + fxRows([
        ['item' => $c['beans'], 'qty' => '1', 'price' => '25.00', 'discount' => '5', 'discount_type' => 'percentage', 'discount_amount' => '1.25', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '2.61', 'total' => '26.36'],
    ], [
        ['amount' => '26.36', 'type' => 1, 'note' => 'refund'],
    ], 'sale_price'));

    assertMatchesGolden('sale-return', moneySnapshot());
});

it('takes stock out and records the refund on a purchase return', function () {
    $c = $this->cafe;

    // Five cartons back to the supplier: 5 x 1.20 = 6.00 + VAT 0.66 = 6.66
    fxPost('POST', '/purchase/return/store', [
        'operation' => 'save', 'party_id' => $c['supplier'], 'return_date' => fxToday(),
        'prefix_code' => 'PR/', 'count_id' => 1, 'reference_no' => null, 'note' => 'expired',
        'round_off' => '0', 'grand_total' => '6.66',
    ] + fxRows([
        ['item' => $c['milk'], 'qty' => '5', 'price' => '1.20', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '0.66', 'total' => '6.66'],
    ], [
        ['amount' => '6.66', 'type' => 1, 'note' => 'supplier refund'],
    ], 'purchase_price'));

    assertMatchesGolden('purchase-return', moneySnapshot());
});

it('refuses payments above the invoice total and leaves no trace', function () {
    $c = $this->cafe;
    $before = moneySnapshot();

    $response = fxPost('POST', '/sale/invoice/store', [
        'operation' => 'save', 'party_id' => $c['office'], 'sale_date' => fxToday(),
        'prefix_code' => 'SL/', 'count_id' => 1, 'reference_no' => null, 'note' => null,
        'round_off' => '0', 'grand_total' => '27.75',
    ] + fxRows([
        ['item' => $c['beans'], 'qty' => '1', 'price' => '25.00', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '2.75', 'total' => '27.75'],
    ], [
        ['amount' => '30.00', 'type' => 1],
    ], 'sale_price'), 409);

    expect($response->json('status'))->toBeFalse()
        ->and(moneySnapshot())->toBe($before);
});

it('characterises the pending-invoice limit for back-office sales', function () {
    // The back-office form sends no invoice_status, so its sales are stored as
    // "pending"; the store refuses a new pending invoice once 10 exist.
    $c = $this->cafe;
    $statuses = [];
    for ($n = 1; $n <= 11; $n++) {
        $_POST = [];
        $response = test()->call('POST', '/sale/invoice/store', [
            'operation' => 'save', 'party_id' => $c['office'], 'sale_date' => fxToday(),
            'prefix_code' => 'SL/', 'count_id' => $n, 'reference_no' => null, 'note' => null,
            'round_off' => '0', 'grand_total' => '2.78',
        ] + fxRows([
            ['item' => $c['croissant'], 'qty' => '1', 'price' => '2.50', 'discount' => '0', 'discount_type' => 'percentage', 'discount_amount' => '0', 'tax' => $c['vat'], 'tax_type' => 'exclusive', 'tax_amount' => '0.28', 'total' => '2.78'],
        ], [], 'sale_price'), [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $statuses[] = $response->status();
    }

    assertMatchesGolden('sale-pending-limit', [
        'http_statuses' => $statuses,
        'stored_statuses' => DB::table('sales')->orderBy('id')->pluck('invoice_status')->all(),
    ]);
});
