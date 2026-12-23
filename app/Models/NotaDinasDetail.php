<?php

namespace App\Models;

use App\Enums\NotaDinasStatus;
use App\Enums\PaymentStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Satu baris permintaan dalam Nota Dinas. paid_amount disinkronkan dari pengeluaran.
 */
class NotaDinasDetail extends Model
{
    protected $fillable = [
        'nota_dinas_id',
        'description',
        'project_id',
        'vendor_id',
        'amount',
        'stage',
        'invoice_number',
        'invoice_path',
        'invoice_name',
        'bank_name',
        'account_number',
        'account_name',
        'sort',
    ];

    protected static function booted(): void
    {
        $guard = function (NotaDinasDetail $detail): void {
            if ($detail->notaDinas && $detail->notaDinas->status !== NotaDinasStatus::Draft) {
                throw ValidationException::withMessages(['details' => 'Rincian Nota Dinas yang sudah diajukan tidak bisa diubah.']);
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'stage' => PaymentStage::class,
        ];
    }

    /**
     * @return BelongsTo<NotaDinas, $this>
     */
    public function notaDinas(): BelongsTo
    {
        return $this->belongsTo(NotaDinas::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function remaining(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }

    public function paymentLabel(): string
    {
        return match (true) {
            (float) $this->paid_amount <= 0 => 'Belum dibayar',
            $this->remaining() > 0.005 => 'Sebagian',
            default => 'Lunas',
        };
    }

    public function syncPaid(): void
    {
        $this->forceFill(['paid_amount' => round((float) $this->expenses()->sum('amount'), 2)])->saveQuietly();
        // Ambil ulang dari database: relasi yang tersimpan di memori bisa memegang status lama.
        $this->notaDinas()->first()?->syncPaymentStatus();
    }
}
