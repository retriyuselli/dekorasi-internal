<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ProjectExpenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProjectExpenses extends ManageRecords
{
    protected static string $resource = ProjectExpenseResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Catat pembayaran')
                ->mutateDataUsing(fn (array $data): array => $data + ['type' => ProjectExpenseResource::type()->value]),
        ];
    }
}
