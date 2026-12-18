<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Projects\Widgets\ProjectStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderWidgets(): array
    {
        return [ProjectStats::class];
    }

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Tambah'),
        ];
    }
}
