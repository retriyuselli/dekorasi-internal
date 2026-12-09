<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Quotation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DocumentPrintController extends Controller
{
    public function quotation(Request $request, Quotation $quotation): View
    {
        abort_unless($request->user()?->can('view', $quotation), 403);

        $quotation->load(['project.customer', 'items']);

        return view('decora.print.quotation', [
            'quotation' => $quotation,
            'company' => Company::query()->first(),
        ]);
    }

    public function invoice(Request $request, Invoice $invoice): View
    {
        abort_unless($request->user()?->can('view', $invoice), 403);

        $invoice->load(['project.customer', 'items', 'payments', 'quotation']);

        return view('decora.print.invoice', [
            'invoice' => $invoice,
            'company' => Company::query()->first(),
        ]);
    }
}
