<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\OperationalExpenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOperationalExpenses extends ManageRecords
{
    protected static string $resource = OperationalExpenseResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Catat pembayaran')
                ->mutateDataUsing(fn (array $data): array => $data + ['type' => OperationalExpenseResource::type()->value]),
        ];
    }
}
