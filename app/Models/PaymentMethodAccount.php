<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use Illuminate\Database\Eloquent\Model;

/**
 * Metode pembayaran transfer bank, dipakai untuk uang masuk maupun uang keluar.
 */
class PaymentMethodAccount extends Model
{
    use BelongsToCompany, LogsMasterData;

    protected $fillable = [
        'company_id',
        'name',
        'bank_name',
        'account_number',
        'account_name',
        'opening_balance',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'opening_balance' => 'decimal:2',
        ];
    }

    /**
     * Hanya metode yang masih aktif, untuk pilihan di form pembayaran.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
