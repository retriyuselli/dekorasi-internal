<?php

namespace App\Filament\Resources\Items\Widgets;

use App\Models\Item;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ItemStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total barang', (string) Item::query()->count()),
            Stat::make('Aktif', (string) Item::query()->where('is_active', true)->count()),
            Stat::make('Belum ada satuan', (string) Item::query()->whereNull('unit_id')->count()),
        ];
    }
}
