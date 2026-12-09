<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'number',
        'project_id',
        'quotation_id',
        'status',
        'issue_date',
        'due_date',
        'discount',
        'tax_percent',
        'subtotal',
        'tax_amount',
        'total',
        'paid_amount',
        'terms',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            if (blank($invoice->number)) {
                $invoice->number = DocumentNumber::next(self::class, 'number', 'INV');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'discount' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /**
     * Sisa tagihan yang belum dibayar.
     */
    public function balance(): float
    {
        return max((float) $this->total - (float) $this->paid_amount, 0);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    /**
     *  HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    /**
     * Menghitung ulang jumlah dibayar dan status dari pembayaran yang masih tercatat.
     */
    public function syncPayments(): void
    {
        if ($this->status === InvoiceStatus::Cancelled) {
            return;
        }

        $paid = round((float) $this->payments()->sum('amount'), 2);
        $total = round((float) $this->total, 2);

        $status = match (true) {
            $paid <= 0 => InvoiceStatus::Unpaid,
            $paid + 0.005 >= $total => InvoiceStatus::Paid,
            default => InvoiceStatus::Partial,
        };

        $this->forceFill(['paid_amount' => $paid, 'status' => $status])->saveQuietly();
    }
}

