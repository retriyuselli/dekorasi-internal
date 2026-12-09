<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'number',
        'invoice_id',
        'amount',
        'paid_on',
        'method',
        'reference',
        'notes',
        'recorded_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            if (blank($payment->number)) {
                $payment->number = DocumentNumber::next(self::class, 'number', 'BYR');
            }
        });

        static::saved(fn (Payment $payment) => self::syncInvoice($payment));
        static::deleted(fn (Payment $payment) => self::syncInvoice($payment));
        static::restored(fn (Payment $payment) => self::syncInvoice($payment));
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'method' => PaymentMethod::class,
        ];
    }

    private static function syncInvoice(Payment $payment): void
    {
        Invoice::query()->find($payment->invoice_id)?->syncPayments();
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
