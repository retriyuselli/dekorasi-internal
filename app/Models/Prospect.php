<?php

namespace App\Models;

use App\Enums\ProspectStatus;
use App\Enums\ProspectType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use Database\Factories\ProspectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prospect extends Model
{
    /** @use HasFactory<ProspectFactory> */
    use BelongsToCompany, HasFactory, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'type',
        'phone',
        'email',
        'address',
        'event_interest',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProspectType::class,
            'status' => ProspectStatus::class,
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class)->orderByDesc('event_date');
    }

    /**
     * @return HasMany<Quotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderByDesc('issue_date')->orderByDesc('id');
    }
}
