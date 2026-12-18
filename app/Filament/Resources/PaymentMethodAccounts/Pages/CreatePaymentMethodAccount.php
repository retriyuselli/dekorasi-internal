<?php

namespace App\Filament\Resources\PaymentMethodAccounts\Pages;

use App\Filament\Resources\PaymentMethodAccounts\PaymentMethodAccountResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentMethodAccount extends CreateRecord
{
    protected static string $resource = PaymentMethodAccountResource::class;
}
