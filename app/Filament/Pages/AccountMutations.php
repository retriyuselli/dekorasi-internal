<?php

namespace App\Filament\Pages;

use App\Models\AccountMutation;
use App\Support\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;

/**
 * Uang masuk dan keluar per rekening; total kolom Nominal = saldo.
 */
class AccountMutations extends Page implements HasTable
{
    use InteractsWithTable;

    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    protected static ?string $slug = 'mutasi-rekening';

    protected static ?string $title = 'Mutasi rekening';

    protected static ?string $navigationLabel = 'Mutasi rekening';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        // Memuat pemasukan dan pengeluaran, jadi butuh akses ke keduanya.
        return Income::canAccess() && Outgoing::canAccess();
    }

    public function getSubheading(): ?string
    {
        return 'Uang masuk dan keluar per rekening. Total nominal adalah saldo.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function getTableRecordKey(Model|array $record): string
    {
        // id pembayaran proyek, pendapatan lain, dan pengeluaran bisa sama.
        return $record->direction.'-'.$record->source.'-'.$record->id;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AccountMutation::query()->with('paymentMethodAccount'))
            ->defaultSort('date', 'desc')
            ->emptyStateHeading('Belum ada mutasi')
            ->emptyStateDescription('Pemasukan dan pengeluaran yang tercatat di rekening akan tampil di sini.')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('direction')->label('Arah')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        AccountMutation::IN => 'Masuk',
                        AccountMutation::OUT => 'Keluar',
                        default => 'Saldo awal',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        AccountMutation::IN => 'success',
                        AccountMutation::OUT => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('reference')->label('Referensi')->searchable(),
                TextColumn::make('title')->label('Keterangan')->searchable()->wrap(),
                TextColumn::make('paymentMethodAccount.name')->label('Metode pembayaran')->placeholder('—'),
                TextColumn::make('amount')->label('Nominal')->alignEnd()->sortable()
                    ->color(fn ($state): string => (float) $state < 0 ? 'danger' : 'success')
                    ->formatStateUsing(fn ($state): string => ((float) $state > 0 ? '+' : '').Money::rupiah($state))
                    ->summarize(Sum::make()->label('Saldo')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('date', '<=', $date))),
                SelectFilter::make('direction')->label('Arah')->options([
                    AccountMutation::IN => 'Masuk',
                    AccountMutation::OUT => 'Keluar',
                    AccountMutation::OPENING => 'Saldo awal',
                ]),
                SelectFilter::make('payment_method_account_id')->label('Metode pembayaran')->relationship('paymentMethodAccount', 'name'),
            ]);
    }
}
