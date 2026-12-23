<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\OtherExpenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOtherExpenses extends ManageRecords
{
    protected static string $resource = OtherExpenseResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Catat pembayaran')
                ->mutateDataUsing(fn (array $data): array => $data + ['type' => OtherExpenseResource::type()->value]),
        ];
    }
}
