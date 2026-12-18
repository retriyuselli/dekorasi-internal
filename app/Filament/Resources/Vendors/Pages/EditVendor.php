<?php

namespace App\Filament\Resources\Vendors\Pages;

use App\Filament\Resources\Vendors\VendorResource;
use App\Models\Vendor;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditVendor extends EditRecord
{
    protected static string $resource = VendorResource::class;

    protected function getActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->before(function (Vendor $record, DeleteAction $action): void {
                if ($record->isUsedByProducts()) {
                    Notification::make()->title('Vendor sudah dipakai produk.')->danger()->send();
                    $action->halt();
                }
            }),
            RestoreAction::make(),
        ];
    }
}
