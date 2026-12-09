<?php

namespace App\Filament\Resources\Vendors\Pages;

use App\Filament\Resources\Vendors\VendorResource;
use App\Filament\Resources\Vendors\Widgets\VendorStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVendors extends ListRecords
{
    protected static string $resource = VendorResource::class;

    protected function getHeaderWidgets(): array
    {
        return [VendorStats::class];
    }

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Tambah'),
        ];
    }
}
