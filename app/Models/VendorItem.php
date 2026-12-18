<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class VendorItem extends Model
{
    use BelongsToCompany, LogsMasterData;

    protected $fillable = [
        'company_id',
        'vendor_id',
        'unit_id',
        'name',
        'image_path',
        'cost_price',
        'sell_price',
        'quantity',
        'gross_profit',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'quantity' => 'decimal:2',
            'gross_profit' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (VendorItem $item): void {
            $item->gross_profit = self::calculateGrossProfit(
                $item->sell_price,
                $item->cost_price,
                $item->quantity,
            );
        });
    }

    public static function calculateGrossProfit(int|float|string|null $sellPrice, int|float|string|null $costPrice, int|float|string|null $quantity): string
    {
        $profit = (Money::amount($sellPrice) - Money::amount($costPrice)) * Money::amount($quantity);

        return number_format($profit, 2, '.', '');
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return HasMany<ProductItem, $this>
     */
    public function productItems(): HasMany
    {
        return $this->hasMany(ProductItem::class);
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Nomor penawaran yang memakai barang ini langsung atau lewat paket produk.
     *
     * @return Collection<int, string>
     */
    public function quotationNumbers(): Collection
    {
        $productIds = $this->productItems()->pluck('product_id');

        return Quotation::query()
            ->whereHas('items', fn (Builder $query) => $query
                ->where('vendor_item_id', $this->id)
                ->orWhereIn('product_id', $productIds))
            ->orderBy('number')
            ->pluck('number');
    }

    /**
     * Nomor invoice yang memakai barang ini langsung atau lewat paket produk penawarannya.
     *
     * @return Collection<int, string>
     */
    public function invoiceNumbers(): Collection
    {
        $productIds = $this->productItems()->pluck('product_id');

        return Invoice::query()
            ->where(fn (Builder $query) => $query
                ->whereHas('items', fn (Builder $items) => $items->where('vendor_item_id', $this->id))
                ->orWhereHas('quotation.items', fn (Builder $items) => $items->whereIn('product_id', $productIds)))
            ->orderBy('number')
            ->pluck('number');
    }
}
