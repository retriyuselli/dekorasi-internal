<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectAddition extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'project_id',
        'vendor_item_id',
        'description',
        'quantity',
        'cost_price',
        'sell_price',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'sell_price' => 'decimal:2',
        ];
    }

    /**
     * Laba kotor baris ini, hanya untuk tim internal.
     */
    public function grossProfit(): float
    {
        return (Money::amount($this->sell_price) - Money::amount($this->cost_price)) * Money::amount($this->quantity);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<VendorItem, $this>
     */
    public function vendorItem(): BelongsTo
    {
        return $this->belongsTo(VendorItem::class);
    }
}
