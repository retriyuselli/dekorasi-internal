<?php

namespace App\Filament\Resources\PaymentMethodAccounts\Pages;

use App\Filament\Resources\PaymentMethodAccounts\PaymentMethodAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentMethodAccounts extends ListRecords
{
    protected static string $resource = PaymentMethodAccountResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Tambah'),
        ];
    }
}
