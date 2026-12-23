<?php

namespace App\Models;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use App\Support\ShieldPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * Pengajuan uang keluar. Semua pengeluaran harus berasal dari baris Nota Dinas yang disetujui.
 */
class NotaDinas extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $table = 'nota_dinas';

    protected $fillable = [
        'company_id',
        'number',
        'date',
        'category',
        'subject',
        'notes',
        'attachment_path',
        'attachment_name',
        'requested_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (NotaDinas $nota): void {
            if (blank($nota->number)) {
                $nota->number = DocumentNumber::next(self::class, 'number', 'ND');
            }

            $nota->status ??= NotaDinasStatus::Draft;
            $nota->requested_by ??= auth()->id();
        });

        static::updating(function (NotaDinas $nota): void {
            // Isi ND terkunci setelah diajukan; hanya kolom alur yang boleh berubah.
            $locked = array_diff(array_keys($nota->getDirty()), ['status', 'submitted_at', 'decided_by', 'decided_at', 'rejection_reason', 'updated_at']);
            if ($locked !== [] && $nota->getOriginal('status') !== NotaDinasStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Nota Dinas yang sudah diajukan tidak bisa diubah.']);
            }
        });

        static::deleting(function (NotaDinas $nota): void {
            if (! $nota->isDraft()) {
                throw ValidationException::withMessages(['status' => 'Hanya Nota Dinas berstatus Draf yang bisa dihapus.']);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'category' => NotaDinasCategory::class,
            'status' => NotaDinasStatus::class,
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<NotaDinasDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(NotaDinasDetail::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isDraft(): bool
    {
        return $this->status === NotaDinasStatus::Draft;
    }

    public function total(): float
    {
        return (float) $this->details()->sum('amount');
    }

    public function submit(): void
    {
        if (! $this->isDraft()) {
            throw ValidationException::withMessages(['status' => 'Hanya Nota Dinas berstatus Draf yang bisa diajukan.']);
        }

        $details = $this->details()->get();
        if ($details->isEmpty()) {
            throw ValidationException::withMessages(['details' => 'Tambahkan minimal satu rincian sebelum mengajukan.']);
        }

        if ($this->category === NotaDinasCategory::Project && $details->contains(fn (NotaDinasDetail $detail): bool => $detail->project_id === null)) {
            throw ValidationException::withMessages(['details' => 'Setiap rincian Nota Dinas Proyek wajib memilih proyek.']);
        }

        $this->forceFill(['status' => NotaDinasStatus::Submitted, 'submitted_at' => now()])->save();
    }

    public function canBeDecidedBy(User $user): bool
    {
        return $this->status === NotaDinasStatus::Submitted
            && $user->can(ShieldPermission::make('approve', 'NotaDinas'))
            && $user->id !== $this->requested_by;
    }

    public function approve(User $user): void
    {
        $this->guardDecision($user);
        $this->forceFill(['status' => NotaDinasStatus::Approved, 'decided_by' => $user->id, 'decided_at' => now(), 'rejection_reason' => null])->save();
    }

    public function reject(User $user, string $reason): void
    {
        $this->guardDecision($user);
        $this->forceFill(['status' => NotaDinasStatus::Rejected, 'decided_by' => $user->id, 'decided_at' => now(), 'rejection_reason' => $reason])->save();
    }

    /**
     * Disetujui menjadi Dibayar saat semua rincian lunas, dan sebaliknya bila pembayaran dihapus.
     */
    public function syncPaymentStatus(): void
    {
        if (! in_array($this->status, [NotaDinasStatus::Approved, NotaDinasStatus::Paid], true)) {
            return;
        }

        $allPaid = $this->details()->get()->every(fn (NotaDinasDetail $detail): bool => $detail->remaining() <= 0.005);
        $this->forceFill(['status' => $allPaid ? NotaDinasStatus::Paid : NotaDinasStatus::Approved])->saveQuietly();
    }

    private function guardDecision(User $user): void
    {
        if ($this->status !== NotaDinasStatus::Submitted) {
            throw ValidationException::withMessages(['status' => 'Hanya Nota Dinas berstatus Diajukan yang bisa diputuskan.']);
        }

        if (! $user->can(ShieldPermission::make('approve', 'NotaDinas'))) {
            throw ValidationException::withMessages(['status' => 'Anda tidak berhak menyetujui Nota Dinas.']);
        }

        if ($user->id === $this->requested_by) {
            throw ValidationException::withMessages(['status' => 'Nota Dinas tidak bisa diputuskan oleh pengajunya sendiri.']);
        }
    }
}
