<?php

namespace App\Filament\Resources\PaymentMethodAccounts\Pages;

use App\Filament\Resources\PaymentMethodAccounts\PaymentMethodAccountResource;
use App\Filament\Resources\PaymentMethodAccounts\Widgets\PaymentMethodAccountStats;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentMethodAccount extends EditRecord
{
    protected static string $resource = PaymentMethodAccountResource::class;

    protected function getHeaderWidgets(): array
    {
        return [PaymentMethodAccountStats::class];
    }

    protected function getActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
