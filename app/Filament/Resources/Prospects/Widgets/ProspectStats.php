<?php

namespace App\Filament\Resources\Prospects\Widgets;

use App\Enums\ProspectStatus;
use App\Models\Prospect;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProspectStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total prospek', (string) Prospect::query()->count()),
            Stat::make('Sedang diproses', (string) Prospect::query()->whereIn('status', [
                ProspectStatus::New, ProspectStatus::Contacted, ProspectStatus::Interested,
            ])->count()),
            Stat::make('Menjadi pelanggan', (string) Prospect::query()->where('status', ProspectStatus::Converted)->count()),
            Stat::make('Tidak lanjut', (string) Prospect::query()->where('status', ProspectStatus::Lost)->count()),
        ];
    }
}
