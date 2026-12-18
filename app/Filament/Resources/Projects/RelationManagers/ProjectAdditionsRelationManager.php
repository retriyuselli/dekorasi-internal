<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Forms\MoneyInput;
use App\Models\ProjectAddition;
use App\Models\VendorItem;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectAdditionsRelationManager extends RelationManager
{
    protected static string $relationship = 'additions';

    protected static ?string $title = 'Penambahan';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedPlusCircle;

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->can('update', $this->getOwnerRecord()) ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                Select::make('vendor_item_id')
                    ->label('Barang atau jasa dari vendor')
                    ->options(fn (): array => VendorItem::query()->with('vendor')->orderBy('name')->get()
                        ->mapWithKeys(fn (VendorItem $item): array => [
                            $item->id => $item->name.' · '.($item->vendor?->name ?? '-').' · '.Money::rupiah($item->sell_price),
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (Set $set, $state): void {
                        $item = filled($state) ? VendorItem::query()->find($state) : null;

                        if ($item) {
                            $set('description', $item->name);
                            $set('cost_price', (float) $item->cost_price);
                            $set('sell_price', (float) $item->sell_price);
                        }
                    })
                    ->columnSpanFull(),
                TextInput::make('description')
                    ->label('Uraian')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('quantity')
                    ->label('Jumlah')
                    ->numeric()
                    ->minValue(0.01)
                    ->default(1)
                    ->required(),
                MoneyInput::make('cost_price')
                    ->label('Harga modal satuan')
                    ->default(0)
                    ->required(),
                MoneyInput::make('sell_price')
                    ->label('Harga jual satuan')
                    ->default(0)
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->emptyStateHeading('Belum ada penambahan')
            ->emptyStateDescription('Tambahkan barang atau jasa dari vendor untuk proyek ini.')
            ->columns([
                TextColumn::make('description')->label('Uraian')->searchable()->wrap(),
                TextColumn::make('vendorItem.vendor.name')->label('Vendor')->placeholder('—')->wrap(),
                TextColumn::make('quantity')->label('Jumlah')->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2, ',', '.'), '0'), ',')),
                TextColumn::make('cost_price')->label('Modal satuan')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('sell_price')->label('Jual satuan')->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('total_cost')
                    ->label('Total modal')
                    ->state(fn (ProjectAddition $record): float => (float) $record->cost_price * (float) $record->quantity)
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('total_sell')
                    ->label('Total jual')
                    ->state(fn (ProjectAddition $record): float => (float) $record->sell_price * (float) $record->quantity)
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('gross_profit')
                    ->label('Laba kotor')
                    ->state(fn (ProjectAddition $record): float => $record->grossProfit())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah')->modalHeading('Tambah penambahan'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->modalHeading('Ubah penambahan'),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
