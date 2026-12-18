<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewQuotation extends ViewRecord
{
    protected static string $resource = QuotationResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = QuotationResource::formItems($this->record);

        return $data;
    }

    protected function getActions(): array
    {
        return [
            QuotationResource::printAction(),
            QuotationResource::createProjectAction(),
            QuotationResource::invoiceAction(),
            EditAction::make(),
        ];
    }
}
