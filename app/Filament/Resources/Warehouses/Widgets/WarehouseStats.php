<?php

namespace App\Filament\Resources\Warehouses\Widgets;

use App\Models\Stock;
use App\Models\Warehouse;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WarehouseStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total gudang', (string) Warehouse::query()->count()),
            Stat::make('Aktif', (string) Warehouse::query()->where('is_active', true)->count()),
            Stat::make('Nilai stok', Money::rupiah(Stock::query()->sum('nominal'))),
        ];
    }
}
