<?php

namespace App\Filament\Resources\Warehouses\Pages;

use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Filament\Resources\Warehouses\Widgets\WarehouseStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWarehouses extends ListRecords
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderWidgets(): array
    {
        return [WarehouseStats::class];
    }

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Tambah'),
        ];
    }
}
