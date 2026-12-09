<?php

namespace App\Modules\Finance\Actions;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPayment
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data): Payment {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === InvoiceStatus::Cancelled) {
                throw ValidationException::withMessages(['amount' => 'Invoice sudah dibatalkan.']);
            }

            if ($locked->status === InvoiceStatus::Paid) {
                throw ValidationException::withMessages(['amount' => 'Invoice sudah lunas.']);
            }

            $amount = round(Money::amount($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran harus lebih dari 0.']);
            }

            if ($amount > $locked->balance() + 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'Jumlah melebihi sisa tagihan '.Money::rupiah($locked->balance()).'.',
                ]);
            }

            return $locked->payments()->create([
                'company_id' => $locked->company_id,
                'amount' => $amount,
                'paid_on' => $data['paid_on'] ?? now()->toDateString(),
                'method' => $data['method'] ?? 'transfer',
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => auth()->id(),
            ]);
        });
    }
}
