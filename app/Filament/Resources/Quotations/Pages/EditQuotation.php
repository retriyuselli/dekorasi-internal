<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Quotation;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditQuotation extends EditRecord
{
    protected static string $resource = QuotationResource::class;

    /**
     * @var list<array<string, mixed>>
     */
    private array $lines = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = QuotationResource::formItems($this->record);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        [$data, $this->lines] = QuotationResource::splitForSave($data);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->items()->delete();
        $this->record->items()->createMany($this->lines);
    }

    protected function getActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->disabled(fn (Quotation $record): bool => QuotationResource::deleteBlockedReason($record) !== null)
                ->tooltip(fn (Quotation $record): ?string => QuotationResource::deleteBlockedReason($record)),
        ];
    }
}
