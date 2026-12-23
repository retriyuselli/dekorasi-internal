<?php

namespace App\Filament\Pages;

use App\Filament\Resources\OtherIncomes\OtherIncomeResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\IncomeEntry;
use App\Models\User;
use App\Support\Money;
use App\Support\ShieldPermission;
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
 * Semua uang masuk dalam satu daftar: pembayaran proyek dan pendapatan lain.
 */
class Income extends Page implements HasTable
{
    use InteractsWithTable;

    /** Sama dengan ListRecords: filter di URL agar bisa ditautkan dari widget rekening. */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    protected static ?string $slug = 'pemasukan';

    protected static ?string $title = 'Pemasukan';

    protected static ?string $navigationLabel = 'Pemasukan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(ShieldPermission::make('viewAny', 'OtherIncome'));
    }

    public function getSubheading(): ?string
    {
        return 'Gabungan pembayaran proyek dan pendapatan lain.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function getTableRecordKey(Model|array $record): string
    {
        return $record->source.'-'.$record->id;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(IncomeEntry::query()->with('paymentMethodAccount'))
            ->defaultSort('date', 'desc')
            ->emptyStateHeading('Belum ada pemasukan')
            ->emptyStateDescription('Pembayaran proyek dan pendapatan lain akan tampil di sini.')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('source')->label('Sumber')->badge()
                    ->formatStateUsing(fn (IncomeEntry $record): string => $record->sourceLabel())
                    ->color(fn (string $state): string => $state === IncomeEntry::SOURCE_PROJECT ? 'success' : 'info'),
                TextColumn::make('reference')->label('Referensi')->searchable(),
                TextColumn::make('title')->label('Keterangan')->searchable()->wrap()
                    ->description(fn (IncomeEntry $record): ?string => $record->party ?? $record->category?->label()),
                TextColumn::make('paymentMethodAccount.name')->label('Metode pembayaran')->placeholder('—'),
                TextColumn::make('amount')->label('Nominal')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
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
                SelectFilter::make('source')->label('Sumber')->options([
                    IncomeEntry::SOURCE_PROJECT => 'Pembayaran proyek',
                    IncomeEntry::SOURCE_OTHER => 'Pendapatan lain',
                ]),
                SelectFilter::make('payment_method_account_id')->label('Metode pembayaran')->relationship('paymentMethodAccount', 'name'),
            ])
            ->recordUrl(fn (IncomeEntry $record): string => $record->source === IncomeEntry::SOURCE_PROJECT
                ? ProjectResource::getUrl('view', ['record' => $record->project_id])
                : OtherIncomeResource::getUrl('edit', ['record' => $record->id]));
    }
}
