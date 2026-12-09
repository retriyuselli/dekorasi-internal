<?php

namespace App\Filament\Resources\Units\Widgets;

use App\Models\Item;
use App\Models\Unit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UnitStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total satuan', (string) Unit::query()->count()),
            Stat::make('Dipakai barang', (string) Item::query()->whereNotNull('unit_id')->distinct()->count('unit_id')),
        ];
    }
}
