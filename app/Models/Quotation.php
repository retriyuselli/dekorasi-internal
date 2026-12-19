<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'number',
        'prospect_id',
        'project_id',
        'status',
        'issue_date',
        'valid_until',
        'discount',
        'tax_percent',
        'subtotal',
        'tax_amount',
        'total',
        'terms',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Quotation $quotation): void {
            if (blank($quotation->number)) {
                $quotation->number = DocumentNumber::next(self::class, 'number', 'PNW');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'issue_date' => 'date',
            'valid_until' => 'date',
            'discount' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Prospect, $this>
     */
    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order');
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Pendapatan penawaran tanpa PPN: subtotal dikurangi diskon. PPN bukan milik perusahaan.
     */
    public function revenueExcludingTax(): float
    {
        return round((float) $this->subtotal - (float) $this->discount, 2);
    }

    /**
     * Laba kotor internal: pendapatan tanpa PPN dikurangi harga modal.
     */
    public function grossProfit(): float
    {
        $cost = (float) $this->items->sum(fn (QuotationItem $item): float => ((float) $item->cost_price) * ((float) $item->quantity));

        return round($this->revenueExcludingTax() - $cost, 2);
    }
}
