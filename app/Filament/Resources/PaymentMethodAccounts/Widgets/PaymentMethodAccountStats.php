<?php

namespace App\Filament\Resources\PaymentMethodAccounts\Widgets;

use App\Filament\Pages\AccountMutations;
use App\Filament\Pages\Income;
use App\Filament\Pages\Outgoing;
use App\Models\Expense;
use App\Models\IncomeEntry;
use App\Models\PaymentMethodAccount;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Di daftar: semua rekening. Di halaman ubah ($record terisi): rekening itu saja.
 */
class PaymentMethodAccountStats extends StatsOverviewWidget
{
    public ?PaymentMethodAccount $record = null;

    protected function getStats(): array
    {
        $scope = fn (Builder $query): Builder => $this->record
            ? $query->where('payment_method_account_id', $this->record->id)
            : $query->whereNotNull('payment_method_account_id');

        $in = (float) $scope(IncomeEntry::query())->sum('amount');
        $out = (float) $scope(Expense::query())->sum('amount');
        $opening = (float) ($this->record ? $this->record->opening_balance : PaymentMethodAccount::query()->sum('opening_balance'));
        $balance = $opening + $in - $out;
        $filter = $this->record ? ['filters' => ['payment_method_account_id' => ['value' => $this->record->id]]] : [];

        $stats = [
            Stat::make('Total masuk', Money::rupiah($in))->color('success')->icon('heroicon-o-arrow-down-circle')
                ->description(Income::canAccess() ? 'Lihat rincian pemasukan' : null)
                ->url(Income::canAccess() ? Income::getUrl($filter) : null),
            Stat::make('Total keluar', Money::rupiah($out))->color('danger')->icon('heroicon-o-arrow-up-circle')
                ->description(Outgoing::canAccess() ? 'Lihat rincian pengeluaran' : null)
                ->url(Outgoing::canAccess() ? Outgoing::getUrl($filter) : null),
            Stat::make('Saldo', Money::rupiah($balance))
                ->color($balance < 0 ? 'danger' : 'primary')->icon('heroicon-o-banknotes')
                ->description($balance < 0 ? 'Saldo minus' : 'Termasuk saldo awal '.Money::rupiah($opening))
                ->url(AccountMutations::canAccess() ? AccountMutations::getUrl($filter) : null),
        ];

        if (! $this->record) {
            $stats[] = Stat::make('Rekening aktif', PaymentMethodAccount::query()->active()->count().' dari '.PaymentMethodAccount::query()->count())
                ->icon('heroicon-o-credit-card');
        }

        return $stats;
    }
}
