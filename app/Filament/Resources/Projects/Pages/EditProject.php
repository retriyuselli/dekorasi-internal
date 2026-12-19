<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Invoice;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('invoice')
                ->label('Invoice')
                ->icon(Heroicon::OutlinedDocumentText)
                ->visible(fn (Project $record): bool => Invoice::query()->where('project_id', $record->id)->exists())
                ->url(fn (Project $record): string => InvoiceResource::getUrl('view', ['record' => Invoice::query()->where('project_id', $record->id)->latest('id')->first()])),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
