<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('laba_rugi')
                ->label('Details')
                ->icon(Heroicon::OutlinedChartBar)
                ->url(fn (Project $record): string => ProjectResource::getUrl('laba-rugi', ['record' => $record])),
            ProjectResource::createInvoiceAction(),
            EditAction::make(),
        ];
    }
}
