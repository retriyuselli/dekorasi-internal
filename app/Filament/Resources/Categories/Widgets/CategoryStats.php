<?php

namespace App\Filament\Resources\Categories\Widgets;

use App\Models\Category;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CategoryStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total kategori', (string) Category::query()->count()),
            Stat::make('Aktif', (string) Category::query()->where('is_active', true)->count()),
            Stat::make('Sub-kategori', (string) Category::query()->whereNotNull('parent_id')->count()),
        ];
    }
}
