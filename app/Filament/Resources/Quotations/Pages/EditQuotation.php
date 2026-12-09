<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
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
        $data['items'] = $this->record->items
            ->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'vendor_item_id' => $item->vendor_item_id,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'cost_price' => (float) $item->cost_price,
            ])
            ->values()
            ->all();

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
            DeleteAction::make(),
        ];
    }
}
