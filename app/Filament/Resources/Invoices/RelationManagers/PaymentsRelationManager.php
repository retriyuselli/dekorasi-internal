<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Modules\Finance\Actions\RecordPayment;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pembayaran';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBanknotes;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('amount')
                    ->label('Jumlah dibayar')
                    ->helperText(fn (): string => 'Sisa tagihan: '.Money::rupiah($this->getOwnerRecord()->balance()))
                    ->numeric()
                    ->minValue(1)
                    ->prefix('Rp')
                    ->default(fn (): float => $this->getOwnerRecord()->balance())
                    ->required(),
                DatePicker::make('paid_on')
                    ->label('Tanggal bayar')
                    ->default(now())
                    ->required()
                    ->native(false)
                    ->displayFormat('d M Y'),
                Select::make('method')
                    ->label('Cara bayar')
                    ->options(PaymentMethod::options())
                    ->default(PaymentMethod::Transfer->value)
                    ->required()
                    ->native(false),
                TextInput::make('reference')
                    ->label('No. referensi / bukti')
                    ->maxLength(255),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->columns(['default' => 1, 'md' => 2]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_on', 'desc')
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('number')->label('Nomor'),
                TextColumn::make('paid_on')->label('Tanggal')->date('d M Y'),
                TextColumn::make('amount')->label('Jumlah')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('method')
                    ->label('Cara bayar')
                    ->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                TextColumn::make('reference')->label('Referensi')->placeholder('—')->wrap(),
                TextColumn::make('recordedBy.name')->label('Dicatat oleh')->placeholder('Sistem'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Catat pembayaran')
                    ->using(fn (array $data): Payment => app(RecordPayment::class)->execute($this->getOwnerRecord(), $data)),
            ])
            ->recordActions([
                ActionGroup::make([
                    DeleteAction::make()
                        ->label('Batalkan')
                        ->modalHeading('Batalkan pembayaran')
                        ->modalDescription('Pembayaran ini dihapus dari riwayat dan sisa tagihan dihitung ulang.'),
                ]),
            ]);
    }
}
