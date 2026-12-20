<?php

namespace App\Filament\Resources\PaymentMethodAccounts;

use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\Resources\PaymentMethodAccounts\Pages\CreatePaymentMethodAccount;
use App\Filament\Resources\PaymentMethodAccounts\Pages\EditPaymentMethodAccount;
use App\Filament\Resources\PaymentMethodAccounts\Pages\ListPaymentMethodAccounts;
use App\Models\PaymentMethodAccount;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentMethodAccountResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = PaymentMethodAccount::class;

    protected static ?string $navigationLabel = 'Metode pembayaran';

    protected static ?string $modelLabel = 'metode pembayaran';

    protected static ?string $pluralModelLabel = 'Metode pembayaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                TextInput::make('name')->label('Nama metode')->required()->maxLength(100)->helperText('Contoh: BCA Operasional'),
                TextInput::make('bank_name')->label('Nama bank')->required()->maxLength(100),
                TextInput::make('account_number')->label('Nomor rekening')->required()->maxLength(50),
                TextInput::make('account_name')->label('Atas nama')->required()->maxLength(150),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama metode')->searchable(),
                TextColumn::make('bank_name')->label('Bank')->searchable(),
                TextColumn::make('account_number')->label('Nomor rekening')->searchable(),
                TextColumn::make('account_name')->label('Atas nama')->searchable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentMethodAccounts::route('/'),
            'create' => CreatePaymentMethodAccount::route('/create'),
            'edit' => EditPaymentMethodAccount::route('/{record}/edit'),
        ];
    }
}
