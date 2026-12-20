<?php

namespace App\Filament\Resources\Prospects;

use App\Enums\ProspectStatus;
use App\Enums\ProspectType;
use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Prospects\Pages\CreateProspect;
use App\Filament\Resources\Prospects\Pages\EditProspect;
use App\Filament\Resources\Prospects\Pages\ListProspects;
use App\Filament\Resources\Prospects\Pages\ViewProspect;
use App\Filament\Resources\Prospects\RelationManagers\ProjectsRelationManager;
use App\Filament\Resources\Prospects\RelationManagers\QuotationsRelationManager;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ProspectResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = Prospect::class;

    protected static ?string $navigationLabel = 'Prospek';

    protected static ?string $modelLabel = 'prospek';

    protected static ?string $pluralModelLabel = 'Prospek';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data prospek')->icon(Heroicon::OutlinedUserPlus)
                    ->description('Semua klien dicatat di sini. Prospek yang sudah punya proyek otomatis berstatus Deal.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->label('Jenis')
                            ->options(ProspectType::options())
                            ->required()
                            ->native(false),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('event_interest')
                            ->label('Minat acara')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->label('Status')
                            ->options(fn (?Prospect $record): array => $record?->status === ProspectStatus::Deal
                                ? ProspectStatus::options()
                                : ProspectStatus::openOptions())
                            ->default(ProspectStatus::New->value)
                            ->disabled(fn (?Prospect $record): bool => $record?->status === ProspectStatus::Deal)
                            ->required()
                            ->native(false),
                        Textarea::make('address')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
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
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->wrap(),
                TextColumn::make('event_interest')->label('Minat acara')->wrap()->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProspectStatus $state): string => $state->label())
                    ->color(fn (ProspectStatus $state): string => $state->color()),
                TextColumn::make('phone')->label('Telepon')->searchable()->toggleable(),
                TextColumn::make('email')->label('Email')->searchable()->wrap()->toggleable(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(ProspectStatus::options()),
                SelectFilter::make('type')->label('Jenis')->options(ProspectType::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make()
                        ->visible(fn ($livewire): bool => ($livewire->getTableFilterState('trashed')['value'] ?? null) === '0')
                        ->accessSelectedRecords()
                        ->before(function (ForceDeleteBulkAction $action): void {
                            $lines = $action->getSelectedRecords()
                                ->filter(fn (Prospect $prospect): bool => self::forceDeleteBlockedReason($prospect) !== null)
                                ->map(fn (Prospect $prospect): string => e($prospect->name).': '.e(self::forceDeleteBlockedReason($prospect)))
                                ->values();

                            if ($lines->isNotEmpty()) {
                                Notification::make()->warning()->title('Sebagian prospek tidak bisa dihapus permanen')
                                    ->body(new HtmlString($lines->implode('<br>')))->persistent()->send();
                            }
                        })
                        ->authorizeIndividualRecords(fn (Model $record): bool => ! $record instanceof Prospect || self::forceDeleteBlockedReason($record) === null),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Alasan prospek tidak bisa dihapus permanen; null berarti boleh.
     * Penawaran dan proyek menahan prospek (restrictOnDelete), termasuk yang sudah dihapus lunak.
     */
    public static function forceDeleteBlockedReason(Prospect $prospect): ?string
    {
        $linked = Quotation::withTrashed()->where('prospect_id', $prospect->id)->exists()
            || Project::withTrashed()->where('prospect_id', $prospect->id)->exists();

        return $linked ? 'Tidak bisa dihapus permanen: prospek masih punya penawaran atau proyek.' : null;
    }

    public static function getRelations(): array
    {
        return [
            ProjectsRelationManager::class,
            QuotationsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProspects::route('/'),
            'create' => CreateProspect::route('/create'),
            'view' => ViewProspect::route('/{record}'),
            'edit' => EditProspect::route('/{record}/edit'),
        ];
    }
}
