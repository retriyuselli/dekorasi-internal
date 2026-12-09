<?php

namespace App\Filament\Resources\Invoices\Widgets;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InvoiceStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total invoice', (string) Invoice::query()->count()),
            Stat::make('Belum dibayar', (string) Invoice::query()->where('status', InvoiceStatus::Unpaid)->count()),
            Stat::make('Dibayar sebagian', (string) Invoice::query()->where('status', InvoiceStatus::Partial)->count()),
            Stat::make('Lunas', (string) Invoice::query()->where('status', InvoiceStatus::Paid)->count()),
        ];
    }
}
