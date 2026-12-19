<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Project;
use App\Models\Quotation;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DocumentPrintController extends Controller
{
    public function quotation(Request $request, Quotation $quotation): View
    {
        abort_unless($request->user()?->can('view', $quotation), 403);

        $quotation->load(['prospect', 'project', 'items.product.components.vendorItem.vendor']);

        return view('decora.print.quotation', [
            'quotation' => $quotation,
            'company' => Company::query()->first(),
        ]);
    }

    public function invoice(Request $request, Invoice $invoice): View
    {
        abort_unless($request->user()?->can('view', $invoice), 403);

        $invoice->load(['project.prospect', 'items', 'payments', 'quotation']);

        $company = Company::query()->first();

        return view('decora.print.invoice', [
            'invoice' => $invoice,
            'company' => $company,
            'logo' => self::logoDataUri($company?->logo_path),
        ]);
    }

    /**
     * Laporan laba rugi satu produk dalam bentuk PDF (ditampilkan langsung di browser).
     */
    public function productProfitLoss(Request $request, Product $product): Response
    {
        abort_unless($request->user()?->can('view', $product), 403);

        $product->load(['category', 'components.vendorItem.vendor']);

        $rows = $product->components->map(function (ProductItem $item): array {
            $vendorItem = $item->vendorItem;
            $quantity = Money::amount($item->quantity);
            $costUnit = Money::amount($vendorItem?->cost_price);
            $sellUnit = Money::amount($vendorItem?->sell_price);

            return [
                'name' => $vendorItem?->name ?? '-',
                'vendor' => $vendorItem?->vendor?->name ?? '-',
                'quantity' => $quantity,
                'cost_unit' => $costUnit,
                'cost_total' => $costUnit * $quantity,
                'sell_unit' => $sellUnit,
                'sell_total' => $sellUnit * $quantity,
            ];
        });

        $cost = $rows->sum('cost_total');
        $componentSell = $rows->sum('sell_total');
        $profit = $componentSell - $cost;

        $company = Company::query()->first();

        $pdf = Pdf::loadView('decora.print.product-profit-loss', [
            'product' => $product,
            'rows' => $rows,
            'cost' => $cost,
            'componentSell' => $componentSell,
            'profit' => $profit,
            'margin' => $componentSell > 0 ? $profit / $componentSell * 100 : null,
            'company' => $company,
            'logo' => self::logoDataUri($company?->logo_path),
        ])->setPaper('a4');

        return $pdf->stream('laba-rugi-'.$product->code.'.pdf');
    }

    /**
     * Laporan laba rugi satu proyek dalam bentuk PDF (ditampilkan langsung di browser).
     */
    public function projectProfitLoss(Request $request, Project $project): Response
    {
        abort_unless($request->user()?->can('view', $project), 403);

        $company = Company::query()->first();

        return Pdf::loadView('decora.print.project-profit-loss', [
            'project' => $project->load('prospect'),
            'pl' => $project->profitLoss(),
            'company' => $company,
            'logo' => self::logoDataUri($company?->logo_path),
        ])->setPaper('a4')->stream('laba-rugi-'.$project->code.'.pdf');
    }

    /**
     * Halaman pratinjau invoice proyek: PDF di dalam iframe, dengan tombol unduh dan kembali.
     */
    public function projectInvoice(Request $request, Project $project): View
    {
        $invoice = $this->projectInvoiceFor($request, $project);

        return view('decora.print.project-invoice-preview', [
            'project' => $project,
            'invoice' => $invoice,
        ]);
    }

    /**
     * PDF invoice proyek, ditampilkan inline (untuk iframe pratinjau).
     */
    public function projectInvoiceStream(Request $request, Project $project): Response
    {
        return $this->projectInvoicePdf($request, $project, false);
    }

    /**
     * PDF invoice proyek sebagai unduhan.
     */
    public function projectInvoiceFile(Request $request, Project $project): Response
    {
        return $this->projectInvoicePdf($request, $project, true);
    }

    private function projectInvoicePdf(Request $request, Project $project, bool $asDownload): Response
    {
        $invoice = $this->projectInvoiceFor($request, $project);
        $invoice->load(['project.prospect', 'items', 'payments', 'quotation']);

        $company = Company::query()->first();

        $pdf = Pdf::loadView('decora.print.invoice', [
            'invoice' => $invoice,
            'company' => $company,
            'logo' => self::logoDataUri($company?->logo_path),
            'pdf' => true,
        ])->setPaper('a4');

        $filename = 'invoice-'.$invoice->number.'.pdf';

        return $asDownload ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Invoice terbaru milik proyek, setelah memeriksa izin lihat.
     */
    private function projectInvoiceFor(Request $request, Project $project): Invoice
    {
        abort_unless($request->user()?->can('view', $project), 403);

        $invoice = Invoice::query()->where('project_id', $project->id)->latest('id')->firstOrFail();
        abort_unless($request->user()?->can('view', $invoice), 403);

        return $invoice;
    }

    /**
     * Logo perusahaan sebagai data URI agar DomPDF bisa menampilkannya (hanya PNG/JPG).
     */
    private static function logoDataUri(?string $path): ?string
    {
        if (blank($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => null,
        };

        if ($mime === null) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($path));
    }
}
