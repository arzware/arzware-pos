<?php

/*
| Render one sale invoice to PDF with mPDF and with DomPDF, from the same HTML
| the product uses for its PDF download. For comparing engines, and output
| before and after an upgrade. Development databases only.
|
| Usage (from the application root):
|   php tools/upgrade/pdf-render.php <sale code> <locale: en|ar> <invoice format> <output dir>
|   php tools/upgrade/pdf-render.php SL/2 ar format-1 /tmp/pdf-check
*/

use App\Http\Controllers\Sale\SaleController;
use App\Models\Sale\Sale;
use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Mpdf\Mpdf;

[$script, $code, $locale, $format, $out] = array_pad($argv, 5, null);
if (! $out) {
    fwrite(STDERR, "usage: php tools/upgrade/pdf-render.php <sale code> <en|ar> <format-1..4> <output dir>\n");
    exit(1);
}

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

Auth::login(User::where('username', 'admin')->firstOrFail());
App::setLocale($locale);
$sale = Sale::where('sale_code', $code)->firstOrFail();
$html = app(SaleController::class)->print(invoiceFormat: $format, id: $sale->id, isPdf: true)->render();

@mkdir($out, 0775, true);
$base = $out.'/'.str_replace('/', '-', $code)."-{$locale}-{$format}";
file_put_contents("{$base}.html", $html);

// mPDF, exactly as SaleController::generatePdf configures it
$mpdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'margin_left' => 2, 'margin_right' => 2,
    'margin_top' => 2, 'margin_bottom' => 2, 'default_font' => 'dejavusans', 'tempDir' => sys_get_temp_dir().'/mpdf']);
$mpdf->WriteHTML($html);
$mpdf->Output("{$base}-mpdf.pdf", 'F');

// DomPDF through the bundled Laravel wrapper (as CloseCashController uses it)
Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4')->save("{$base}-dompdf.pdf");

echo "{$base}-mpdf.pdf\n{$base}-dompdf.pdf\n";
