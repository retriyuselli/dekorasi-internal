<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductItem extends Model
{
    protected $fillable = [
        'product_id',
        'vendor_item_id',
        'quantity',
        'sort_order',
    ];

    protected static function booted(): void
    {
        // Harga paket selalu mengikuti total harga jual komponen terbaru.
        $refresh = function (self $item): void {
            $product = $item->product()->first();

            $product?->update(['sell_price' => Product::totalsFor(
                $product->components()->get()->map(fn (self $component): array => [
                    'vendor_item_id' => $component->vendor_item_id,
                    'quantity' => $component->quantity,
                ]),
                'sell',
            )]);
        };

        static::saved($refresh);
        static::deleted($refresh);
    }

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<VendorItem, $this>
     */
    public function vendorItem(): BelongsTo
    {
        return $this->belongsTo(VendorItem::class);
    }
}
