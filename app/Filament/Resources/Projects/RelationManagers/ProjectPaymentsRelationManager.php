<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Forms\MoneyInput;
use App\Models\PaymentMethodAccount;
use App\Models\ProjectPayment;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class ProjectPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pembayaran';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBanknotes;

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->can('update', $this->getOwnerRecord()) ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                DatePicker::make('paid_on')
                    ->label('Tanggal bayar')
                    ->default(fn () => now('Asia/Jakarta')->toDateString())
                    ->required(),
                MoneyInput::make('amount')
                    ->label('Nominal pembayaran')
                    ->default(0)
                    ->required(),
                Select::make('payment_method_account_id')
                    ->label('Metode pembayaran')
                    ->options(fn (): array => PaymentMethodAccount::query()->active()->orderBy('name')->get()
                        ->mapWithKeys(fn (PaymentMethodAccount $account): array => [
                            $account->id => $account->name.' · '.$account->bank_name.' · '.$account->account_number,
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->required(),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->helperText('Nama pengirim atau pemilik rekening.')
                    ->maxLength(150),
                FileUpload::make('proof_path')
                    ->label('Bukti pembayaran')
                    ->disk('local')
                    ->directory('project-payment-proofs')
                    ->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->required()
                    ->storeFileNamesIn('proof_name')
                    ->helperText('PDF atau gambar. Maksimum 5 MB.')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Keterangan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_on')
            ->emptyStateHeading('Belum ada pembayaran')
            ->emptyStateDescription('Catat pembayaran yang masuk dari klien untuk proyek ini.')
            ->columns([
                TextColumn::make('paid_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('paymentMethodAccount.name')->label('Metode pembayaran')->placeholder('—'),
                TextColumn::make('name')->label('Nama')->placeholder('—')->wrap(),
                TextColumn::make('notes')->label('Keterangan')->placeholder('—')->wrap()->toggleable(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah')->modalHeading('Tambah pembayaran'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('bukti')
                        ->label('Unduh bukti')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(fn (ProjectPayment $record): bool => filled($record->proof_path) && Storage::disk('local')->exists($record->proof_path))
                        ->action(fn (ProjectPayment $record) => Storage::disk('local')->download(
                            $record->proof_path,
                            $record->proof_name ?: basename($record->proof_path),
                        )),
                    EditAction::make()->modalHeading('Ubah pembayaran'),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
