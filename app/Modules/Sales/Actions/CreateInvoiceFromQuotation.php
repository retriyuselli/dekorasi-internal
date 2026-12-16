<?php

namespace App\Modules\Sales\Actions;

use App\Enums\InvoiceStatus;
use App\Enums\QuotationStatus;
use App\Models\Invoice;
use App\Models\Quotation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateInvoiceFromQuotation
{
    public const DEFAULT_PAYMENT_DAYS = 14;

    public function execute(Quotation $quotation): Invoice
    {
        return DB::transaction(function () use ($quotation): Invoice {
            $locked = Quotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== QuotationStatus::Approved) {
                throw ValidationException::withMessages([
                    'status' => 'Invoice hanya bisa dibuat dari penawaran yang sudah disetujui.',
                ]);
            }

            if ($locked->project_id === null) {
                throw ValidationException::withMessages([
                    'project_id' => 'Buat proyek dari penawaran ini sebelum membuat invoice.',
                ]);
            }

            if (Invoice::query()->where('quotation_id', $locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Penawaran ini sudah punya invoice.',
                ]);
            }

            $invoice = Invoice::query()->create([
                'company_id' => $locked->company_id,
                'project_id' => $locked->project_id,
                'quotation_id' => $locked->id,
                'status' => InvoiceStatus::Unpaid,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(self::DEFAULT_PAYMENT_DAYS)->toDateString(),
                'discount' => $locked->discount,
                'tax_percent' => $locked->tax_percent,
                'subtotal' => $locked->subtotal,
                'tax_amount' => $locked->tax_amount,
                'total' => $locked->total,
                'paid_amount' => 0,
                'terms' => $locked->terms,
                'notes' => $locked->notes,
            ]);

            foreach ($locked->items as $item) {
                $invoice->items()->create([
                    'vendor_item_id' => $item->vendor_item_id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'cost_price' => $item->cost_price,
                    'line_total' => $item->line_total,
                    'sort_order' => $item->sort_order,
                ]);
            }

            return $invoice;
        });
    }
}
