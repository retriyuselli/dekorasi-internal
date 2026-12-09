<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsMasterData;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Paket yang dijual ke klien. Isinya kumpulan harga vendor (ProductItem).
 */
class Product extends Model
{
    use BelongsToCompany, LogsMasterData, SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'category_id',
        'sell_price',
        'description',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sell_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (blank($product->code)) {
                $product->code = DocumentNumber::next(self::class, 'code', 'PRD');
            }
        });
    }

    /**
     * Harga modal dari semua komponen vendor.
     */
    public function costTotal(): string
    {
        return self::sumComponents($this->components, fn (ProductItem $item): string => $item->vendorItem?->cost_price ?? '0');
    }

    /**
     * Total harga jual semua komponen, dipakai sebagai acuan saat mengisi harga paket.
     */
    public function componentSellTotal(): string
    {
        return self::sumComponents($this->components, fn (ProductItem $item): string => $item->vendorItem?->sell_price ?? '0');
    }

    /**
     * Harga modal dan harga jual dari daftar komponen, dihitung sebelum disimpan.
     *
     * @param  iterable<array{vendor_item_id?: int|string|null, quantity?: int|float|string|null}>  $components
     */
    public static function totalsFor(iterable $components, string $side = 'cost'): string
    {
        $total = 0.0;

        foreach ($components as $component) {
            $vendorItem = filled($component['vendor_item_id'] ?? null)
                ? VendorItem::query()->find($component['vendor_item_id'])
                : null;

            if (! $vendorItem) {
                continue;
            }

            $price = $side === 'sell' ? $vendorItem->sell_price : $vendorItem->cost_price;
            $total += Money::amount($price) * Money::amount($component['quantity'] ?? 1);
        }

        return number_format($total, 2, '.', '');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductItem, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(ProductItem::class)->orderBy('sort_order')->orderBy('id');
    }

    private static function sumComponents(iterable $components, callable $priceOf): string
    {
        $total = 0.0;

        foreach ($components as $component) {
            $total += Money::amount($priceOf($component)) * Money::amount($component->quantity);
        }

        return number_format($total, 2, '.', '');
    }
}
