<?php

namespace App\Filament\Pages;

use App\Enums\NotaDinasCategory;
use App\Filament\Resources\Expenses\OperationalExpenseResource;
use App\Filament\Resources\Expenses\OtherExpenseResource;
use App\Filament\Resources\Expenses\ProjectExpenseResource;
use App\Models\Expense;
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
use Livewire\Attributes\Url;

/**
 * Semua uang keluar dalam satu daftar: proyek, operasional, dan lain-lain.
 */
class Outgoing extends Page implements HasTable
{
    use InteractsWithTable;

    /** Sama dengan ListRecords: filter di URL agar bisa ditautkan dari widget rekening. */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    protected static ?string $slug = 'pengeluaran';

    protected static ?string $title = 'Semua Pengeluaran';

    protected static ?string $navigationLabel = 'Semua Pengeluaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengeluaran';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 0;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(ShieldPermission::make('viewAny', 'Expense'));
    }

    public function getSubheading(): ?string
    {
        return 'Gabungan pengeluaran proyek, operasional, dan lain-lain.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Expense::query()->with(['detail.notaDinas', 'detail.project', 'detail.vendor', 'paymentMethodAccount']))
            ->defaultSort('paid_on', 'desc')
            ->emptyStateHeading('Belum ada pengeluaran')
            ->emptyStateDescription('Pembayaran dari Nota Dinas yang disetujui akan tampil di sini.')
            ->columns([
                TextColumn::make('paid_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn (NotaDinasCategory $state): string => $state->label())
                    ->color(fn (NotaDinasCategory $state): string => match ($state) {
                        NotaDinasCategory::Project => 'success',
                        NotaDinasCategory::Operational => 'warning',
                        NotaDinasCategory::Other => 'gray',
                    }),
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('detail.notaDinas.number')->label('Nota Dinas'),
                TextColumn::make('detail.description')->label('Keperluan')->wrap()
                    ->description(fn (Expense $record): ?string => collect([$record->detail?->project?->name, $record->detail?->vendor?->name])->filter()->implode(' · ') ?: null),
                TextColumn::make('paymentMethodAccount.name')->label('Metode pembayaran')->placeholder('—'),
                TextColumn::make('amount')->label('Nominal')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
            ])
            ->filters([
                Filter::make('paid_on')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('paid_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('paid_on', '<=', $date))),
                SelectFilter::make('type')->label('Jenis')->options(NotaDinasCategory::options()),
                SelectFilter::make('payment_method_account_id')->label('Metode pembayaran')->relationship('paymentMethodAccount', 'name'),
            ])
            // Ubah/hapus tetap di menu jenisnya masing-masing.
            ->recordUrl(fn (Expense $record): string => match ($record->type) {
                NotaDinasCategory::Project => ProjectExpenseResource::getUrl(),
                NotaDinasCategory::Operational => OperationalExpenseResource::getUrl(),
                NotaDinasCategory::Other => OtherExpenseResource::getUrl(),
            });
    }
}
