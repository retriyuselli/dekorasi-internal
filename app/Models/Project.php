<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\ProspectStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToCompany, HasFactory, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'prospect_id',
        'event_type',
        'event_date',
        'venue',
        'address',
        'project_manager_id',
        'status',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            if (blank($project->code)) {
                $project->code = self::nextCode();
            }
        });

        // Prospek yang sudah punya proyek otomatis menjadi Deal.
        static::created(function (Project $project): void {
            Prospect::query()
                ->whereKey($project->prospect_id)
                ->where('status', '!=', ProspectStatus::Lost)
                ->update(['status' => ProspectStatus::Deal]);
        });
    }

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'status' => ProjectStatus::class,
        ];
    }

    /**
     * Kode berurutan per bulan, misalnya PRJ-202612-0001.
     */
    public static function nextCode(): string
    {
        $prefix = 'PRJ-'.now()->format('Ym').'-';

        $last = static::query()
            ->withTrashed()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $next = $last ? ((int) substr((string) $last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return HasMany<Quotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderByDesc('issue_date')->orderByDesc('id');
    }

    /**
     * @return BelongsTo<Prospect, $this>
     */
    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    /**
     * @return HasMany<ProjectAddition, $this>
     */
    public function additions(): HasMany
    {
        return $this->hasMany(ProjectAddition::class)->orderBy('id');
    }

    /**
     * @return HasMany<ProjectReduction, $this>
     */
    public function reductions(): HasMany
    {
        return $this->hasMany(ProjectReduction::class)->orderBy('id');
    }
}
