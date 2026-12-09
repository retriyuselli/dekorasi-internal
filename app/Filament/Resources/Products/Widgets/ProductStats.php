<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total produk', (string) Product::query()->count()),
            Stat::make('Sudah berisi komponen', (string) Product::query()->has('components')->count()),
            Stat::make('Belum berisi komponen', (string) Product::query()->doesntHave('components')->count()),
        ];
    }
}
