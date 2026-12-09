<?php

namespace App\Filament\Resources\Vendors\Widgets;

use App\Models\Vendor;
use App\Models\VendorItem;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VendorStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total vendor', (string) Vendor::query()->count()),
            Stat::make('Total harga vendor', (string) VendorItem::query()->count()),
        ];
    }
}
