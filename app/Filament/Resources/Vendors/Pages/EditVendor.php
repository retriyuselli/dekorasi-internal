<?php

namespace App\Filament\Resources\Vendors\Pages;

use App\Filament\Resources\Vendors\VendorResource;
use App\Models\Vendor;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditVendor extends EditRecord
{
    protected static string $resource = VendorResource::class;

    protected function getActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->disabled(fn (Vendor $record): bool => VendorResource::deleteBlockedReason($record) !== null)
                ->tooltip(fn (Vendor $record): ?string => VendorResource::deleteBlockedReason($record)),
            RestoreAction::make(),
        ];
    }
}
