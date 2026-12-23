<?php

namespace App\Filament\Resources\OtherIncomes;

use App\Enums\OtherIncomeCategory;
use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\Forms\MoneyInput;
use App\Filament\Resources\OtherIncomes\Pages\CreateOtherIncome;
use App\Filament\Resources\OtherIncomes\Pages\EditOtherIncome;
use App\Filament\Resources\OtherIncomes\Pages\ListOtherIncomes;
use App\Models\OtherIncome;
use App\Models\PaymentMethodAccount;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class OtherIncomeResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = OtherIncome::class;

    protected static ?string $slug = 'pendapatan-lain';

    protected static ?string $navigationLabel = 'Pendapatan lain';

    protected static ?string $modelLabel = 'pendapatan lain';

    protected static ?string $pluralModelLabel = 'Pendapatan lain';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                DatePicker::make('received_on')->label('Tanggal terima')->default(fn () => now('Asia/Jakarta')->toDateString())->required(),
                MoneyInput::make('amount')->label('Nominal')->required()
                    ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                        if (Money::isAmount($value) && Money::amount($value) <= 0) {
                            $fail('Nominal harus lebih dari nol.');
                        }
                    }),
                Select::make('payment_method_account_id')
                    ->label('Masuk ke metode pembayaran')
                    ->options(fn (): array => PaymentMethodAccount::query()->active()->orderBy('name')->get()
                        ->mapWithKeys(fn (PaymentMethodAccount $account): array => [
                            $account->id => $account->name.' · '.$account->bank_name.' · '.$account->account_number,
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->required(),
                Select::make('category')->label('Kategori')->options(OtherIncomeCategory::options())->native(false)->required(),
                TextInput::make('description')->label('Keterangan')->required()->maxLength(255)->helperText('Contoh: Sewa 20 kursi Tiffany ke EO Bintang')->columnSpanFull(),
                FileUpload::make('proof_path')
                    ->label('Bukti')
                    ->disk('local')
                    ->directory('other-income-proofs')
                    ->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->storeFileNamesIn('proof_name')
                    ->helperText('Opsional. PDF atau gambar, maksimum 5 MB.')
                    ->columnSpanFull(),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_on', 'desc')
            ->emptyStateHeading('Belum ada pendapatan lain')
            ->emptyStateDescription('Catat uang masuk di luar pembayaran proyek, misalnya sewa barang atau bunga bank.')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('received_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('category')->label('Kategori')->badge()->formatStateUsing(fn (OtherIncomeCategory $state): string => $state->label()),
                TextColumn::make('description')->label('Keterangan')->searchable()->wrap(),
                TextColumn::make('paymentMethodAccount.name')->label('Metode pembayaran'),
                TextColumn::make('amount')->label('Nominal')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
            ])
            ->filters([
                Filter::make('received_on')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('received_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('received_on', '<=', $date))),
                SelectFilter::make('category')->label('Kategori')->options(OtherIncomeCategory::options()),
                SelectFilter::make('payment_method_account_id')->label('Metode pembayaran')->relationship('paymentMethodAccount', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('bukti')
                        ->label('Unduh bukti')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(fn (OtherIncome $record): bool => filled($record->proof_path) && Storage::disk('local')->exists($record->proof_path))
                        ->action(fn (OtherIncome $record) => Storage::disk('local')->download($record->proof_path, $record->proof_name ?: basename($record->proof_path))),
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOtherIncomes::route('/'),
            'create' => CreateOtherIncome::route('/create'),
            'edit' => EditOtherIncome::route('/{record}/edit'),
        ];
    }
}
