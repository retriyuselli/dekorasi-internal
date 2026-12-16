<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('laba_rugi_pdf')
                ->label('Laba rugi (PDF)')
                ->icon(Heroicon::OutlinedDocumentChartBar)
                ->url(fn (Product $record): string => route('decora.print.product.profit-loss', $record))
                ->openUrlInNewTab(),
            EditAction::make(),
        ];
    }
}
