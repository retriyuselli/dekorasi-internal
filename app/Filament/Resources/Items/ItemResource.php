<?php

namespace App\Filament\Resources\Items;

use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Items\Pages\CreateItem;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Filament\Resources\Items\Pages\ListItems;
use App\Filament\Resources\Items\Pages\ViewItem;
use App\Models\Item;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ItemResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = Item::class;

    protected static ?string $navigationLabel = 'Barang';

    protected static ?string $modelLabel = 'barang';

    protected static ?string $pluralModelLabel = 'Barang';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data barang')->icon(Heroicon::OutlinedCube)->description('Barang dekorasi milik perusahaan. Kode disimpan dalam huruf besar.')
                    ->schema([
                        TextInput::make('name')->label('Nama')->required()->maxLength(255),
                        TextInput::make('code')
                            ->label('Kode')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true)
                            ->helperText('Disimpan dalam huruf besar.'),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        Select::make('unit_id')
                            ->label('Satuan')
                            ->relationship('unit', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name.' ('.$record->symbol.')')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        TextInput::make('min_quantity')
                            ->label('Stok minimum')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Peringatan muncul di dashboard jika total stok di semua gudang sama dengan atau di bawah angka ini. Isi 0 untuk mematikan.'),
                        Select::make('vendor_id')
                            ->label('Pemasok')
                            ->relationship('vendor', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                        Textarea::make('notes')->label('Catatan')->rows(3)->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
                Section::make('Ringkasan')->icon(Heroicon::OutlinedChartBar)
                    ->visible(fn (?Item $record): bool => filled($record))
                    ->schema([
                        Placeholder::make('stock')
                            ->label('Nilai stok di gudang')
                            ->content(fn (?Item $record): string => Money::rupiah($record->stocks()->sum('nominal'))),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::Modal)
            ->stackedOnMobile()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withSum('stocks as nominal_total', 'nominal'))
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable()->wrap(),
                TextColumn::make('category.name')->label('Kategori')->toggleable(),
                TextColumn::make('unit.symbol')->label('Satuan'),
                TextColumn::make('nominal_total')->label('Nominal')->state(fn (Item $record): string => Money::rupiah($record->getAttribute('nominal_total') ?? 0)),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->before(function (Item $record, DeleteAction $action): void {
                        if ($record->stocks()->exists()) {
                            Notification::make()->title('Barang masih tersimpan di gudang.')->danger()->send();
                            $action->halt();
                        }
                    }),
                ]),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'view' => ViewItem::route('/{record}'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
