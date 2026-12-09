<?php

namespace App\Filament\Resources\Customers\Widgets;

use App\Models\Customer;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CustomerStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total pelanggan', (string) Customer::query()->count()),
            Stat::make('Baru bulan ini', (string) Customer::query()->where('created_at', '>=', now()->startOfMonth())->count()),
        ];
    }
}
