<?php

namespace App\Models;

use App\Enums\OtherIncomeCategory;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Uang masuk di luar pembayaran proyek, misalnya sewa barang atau bunga bank.
 */
class OtherIncome extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'number',
        'received_on',
        'amount',
        'payment_method_account_id',
        'category',
        'description',
        'proof_path',
        'proof_name',
        'notes',
        'recorded_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (OtherIncome $income): void {
            if (blank($income->number)) {
                $income->number = DocumentNumber::next(self::class, 'number', 'PLL');
            }

            $income->recorded_by ??= auth()->id();
        });
    }

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'amount' => 'decimal:2',
            'category' => OtherIncomeCategory::class,
        ];
    }

    /**
     * @return BelongsTo<PaymentMethodAccount, $this>
     */
    public function paymentMethodAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentMethodAccount::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
