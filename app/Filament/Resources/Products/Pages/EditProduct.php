<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->modalHeading('Preview paket')
                ->modalDescription('Komponen dan harga dari data yang tersimpan.')
                ->modalContent(fn (Product $record) => ProductResource::previewHtml($record))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup'),
            ViewAction::make(),
            DeleteAction::make()
                ->disabled(fn (Product $record): bool => ProductResource::deleteBlockedReason($record) !== null)
                ->tooltip(fn (Product $record): ?string => ProductResource::deleteBlockedReason($record)),
        ];
    }
}
