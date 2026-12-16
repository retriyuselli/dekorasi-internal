<?php

namespace App\Filament\Resources\Vendors\Pages;

use App\Filament\Resources\Vendors\VendorResource;
use App\Models\Vendor;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewVendor extends ViewRecord
{
    protected static string $resource = VendorResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->modalHeading('Preview harga')
                ->modalDescription('Semua harga barang dan jasa vendor ini.')
                ->modalContent(fn (Vendor $record) => VendorResource::pricePreviewHtml($record))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup'),
            EditAction::make(),
        ];
    }
}
