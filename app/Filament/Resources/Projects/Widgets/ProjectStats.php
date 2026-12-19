<?php

namespace App\Filament\Resources\Projects\Widgets;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProjectStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total proyek', (string) Project::query()->count()),
            Stat::make('Pending', (string) Project::query()->where('status', ProjectStatus::Pending)->count()),
            Stat::make('Berjalan', (string) Project::query()->where('status', ProjectStatus::InProgress)->count()),
            Stat::make('Selesai', (string) Project::query()->where('status', ProjectStatus::Done)->count()),
        ];
    }
}
