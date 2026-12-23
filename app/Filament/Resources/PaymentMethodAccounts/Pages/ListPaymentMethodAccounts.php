<?php

namespace App\Filament\Resources\PaymentMethodAccounts\Pages;

use App\Filament\Resources\PaymentMethodAccounts\PaymentMethodAccountResource;
use App\Filament\Resources\PaymentMethodAccounts\Widgets\PaymentMethodAccountStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentMethodAccounts extends ListRecords
{
    protected static string $resource = PaymentMethodAccountResource::class;

    protected function getHeaderWidgets(): array
    {
        return [PaymentMethodAccountStats::class];
    }

    protected function getActions(): array
    {
        return [
            CreateAction::make()->label('Tambah'),
        ];
    }
}
