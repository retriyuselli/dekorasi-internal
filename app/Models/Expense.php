<?php

namespace App\Models;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * Uang yang benar-benar keluar, selalu membayar satu baris Nota Dinas yang disetujui.
 */
class Expense extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'number',
        'type',
        'nota_dinas_detail_id',
        'paid_on',
        'amount',
        'payment_method_account_id',
        'proof_path',
        'proof_name',
        'notes',
        'recorded_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Expense $expense): void {
            if (blank($expense->number)) {
                $expense->number = DocumentNumber::next(self::class, 'number', 'PKL');
            }

            $expense->recorded_by ??= auth()->id();
        });

        static::saving(fn (Expense $expense) => $expense->assertPayable());
        static::restoring(fn (Expense $expense) => $expense->assertPayable());

        static::saved(function (Expense $expense): void {
            $expense->detail?->syncPaid();

            if ($expense->wasChanged('nota_dinas_detail_id') && $expense->getOriginal('nota_dinas_detail_id')) {
                NotaDinasDetail::query()->find($expense->getOriginal('nota_dinas_detail_id'))?->syncPaid();
            }
        });
        static::deleted(fn (Expense $expense) => $expense->detail?->syncPaid());
        static::restored(fn (Expense $expense) => $expense->detail?->syncPaid());
    }

    protected function casts(): array
    {
        return [
            'type' => NotaDinasCategory::class,
            'paid_on' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<NotaDinasDetail, $this>
     */
    public function detail(): BelongsTo
    {
        return $this->belongsTo(NotaDinasDetail::class, 'nota_dinas_detail_id');
    }

    /**
     * @return BelongsTo<PaymentMethodAccount, $this>
     */
    public function paymentMethodAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentMethodAccount::class);
    }

    /**
     * Sisa yang masih boleh dibayar untuk baris ini, tanpa menghitung pengeluaran ini sendiri.
     */
    public static function remainingFor(NotaDinasDetail $detail, ?int $ignoreExpenseId = null): float
    {
        $paid = (float) $detail->expenses()->when($ignoreExpenseId, fn ($q) => $q->whereKeyNot($ignoreExpenseId))->sum('amount');

        return round((float) $detail->amount - $paid, 2);
    }

    private function assertPayable(): void
    {
        $detail = NotaDinasDetail::query()->with('notaDinas')->find($this->nota_dinas_detail_id);
        $nota = $detail?->notaDinas;

        if (! $nota || ! in_array($nota->status, [NotaDinasStatus::Approved, NotaDinasStatus::Paid], true)) {
            throw ValidationException::withMessages(['nota_dinas_detail_id' => 'Pengeluaran hanya untuk rincian Nota Dinas yang sudah disetujui.']);
        }

        if ($nota->category !== $this->type) {
            throw ValidationException::withMessages(['nota_dinas_detail_id' => 'Jenis pengeluaran tidak sama dengan kategori Nota Dinas.']);
        }

        if ((float) $this->amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari nol.']);
        }

        if ((float) $this->amount > self::remainingFor($detail, $this->exists ? $this->id : null) + 0.005) {
            throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa yang disetujui di Nota Dinas.']);
        }
    }
}
