<?php

namespace App\Filament\Resources\Projects;

use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Filament\Concerns\CountsNavigationBadge;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ProjectProfitLoss;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\ProjectAdditionsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\ProjectExpensesRelationManager;
use App\Filament\Resources\Projects\RelationManagers\ProjectPaymentsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\ProjectReductionsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\QuotationsRelationManager;
use App\Models\EventType;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quotation;
use App\Modules\Sales\Actions\CreateInvoiceFromQuotation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectResource extends Resource
{
    use CountsNavigationBadge;

    protected static ?string $model = Project::class;

    protected static ?string $navigationLabel = 'Proyek';

    protected static ?string $modelLabel = 'proyek';

    protected static ?string $pluralModelLabel = 'Proyek';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    // Proyek hanya dibuat dari penawaran yang disetujui (tombol Buat proyek di penawaran).
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data acara')->icon(Heroicon::OutlinedCalendarDays)
                    ->description('Setiap proyek terhubung dengan satu prospek dan satu tanggal acara.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama acara')
                            ->required()
                            ->maxLength(255),
                        Select::make('prospect_id')
                            ->label('Prospek')
                            ->relationship('prospect', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        Select::make('event_type')
                            ->label('Jenis acara')
                            ->options(EventType::options())
                            ->createOptionForm([
                                TextInput::make('name')->label('Nama jenis acara')->required()->maxLength(100)->rule(Rule::unique('event_types', 'name')),
                            ])
                            ->createOptionUsing(fn (array $data): string => EventType::query()->create(['name' => $data['name'], 'slug' => Str::slug($data['name'])])->slug)
                            ->required()
                            ->native(false),
                        DatePicker::make('event_date')
                            ->label('Tanggal acara')
                            ->required()
                            ->native(false)
                            ->displayFormat('d M Y'),
                        TextInput::make('venue')
                            ->label('Lokasi acara')
                            ->maxLength(255),
                        Select::make('project_manager_id')
                            ->label('Penanggung jawab')
                            ->relationship('projectManager', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('status')
                            ->label('Status')
                            ->options(ProjectStatus::options())
                            ->default(ProjectStatus::Pending->value)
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
            ->stackedOnMobile()
            // Tabel pendek memotong popover filter; tampilkan sebagai modal.
            ->filtersLayout(FiltersLayout::Modal)
            ->defaultSort('event_date')
            ->columns([
                TextColumn::make('event_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('name')->label('Acara')->searchable()->wrap(),
                TextColumn::make('prospect.name')->label('Prospek')->searchable()->wrap(),
                TextColumn::make('event_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => EventType::label($state)),
                TextColumn::make('venue')->label('Lokasi')->wrap()->toggleable(),
                TextColumn::make('projectManager.name')->label('Penanggung jawab')->placeholder('—')->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProjectStatus $state): string => $state->label())
                    ->color(fn (ProjectStatus $state): string => $state->color()),
                TextColumn::make('code')->label('Kode')->searchable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(ProjectStatus::options()),
                SelectFilter::make('event_type')->label('Jenis acara')->options(fn (): array => EventType::options()),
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
                    RestoreBulkAction::make(),
                    // Hanya muncul saat filter "Hanya data yang dihapus" aktif.
                    ForceDeleteBulkAction::make()
                        ->visible(fn ($livewire): bool => ($livewire->getTableFilterState('trashed')['value'] ?? null) === '0')
                        ->accessSelectedRecords()
                        ->before(function (ForceDeleteBulkAction $action): void {
                            $lines = $action->getSelectedRecords()
                                ->filter(fn (Project $project): bool => self::forceDeleteBlockedReason($project) !== null)
                                ->map(fn (Project $project): string => e($project->name).': '.e(self::forceDeleteBlockedReason($project)))
                                ->values();

                            if ($lines->isNotEmpty()) {
                                Notification::make()->warning()->title('Sebagian proyek tidak bisa dihapus permanen')
                                    ->body(new HtmlString($lines->implode('<br>')))->persistent()->send();
                            }
                        })
                        ->authorizeIndividualRecords(fn (Model $record): bool => ! $record instanceof Project || self::forceDeleteBlockedReason($record) === null),
                ]),
            ]);
    }

    /**
     * Penawaran proyek yang sudah disetujui dan belum punya invoice.
     */
    public static function invoiceableQuotation(Project $project): ?Quotation
    {
        return Quotation::query()
            ->where('project_id', $project->id)
            ->where('status', QuotationStatus::Approved)
            ->whereDoesntHave('invoice')
            ->latest('id')
            ->first();
    }

    public static function createInvoiceAction(): Action
    {
        return Action::make('createInvoice')
            ->label('Buat invoice')
            ->icon(Heroicon::OutlinedReceiptPercent)
            ->requiresConfirmation()
            ->modalHeading('Buat invoice dari penawaran')
            ->modalDescription('Isi dan total penawaran yang sudah disetujui disalin ke invoice baru.')
            ->visible(fn (Project $record): bool => self::invoiceableQuotation($record) !== null
                && (bool) auth()->user()?->can('create', Invoice::class))
            ->action(function (Project $record) {
                $quotation = self::invoiceableQuotation($record);

                if ($quotation === null) {
                    Notification::make()->danger()->title('Tidak ada penawaran yang bisa diinvoice.')->send();

                    return;
                }

                $invoice = app(CreateInvoiceFromQuotation::class)->execute($quotation);

                return redirect(InvoiceResource::getUrl('view', ['record' => $invoice]));
            });
    }

    /**
     * Alasan proyek tidak bisa dihapus permanen; null berarti boleh.
     * Penawaran dan invoice menahan proyek (restrictOnDelete), termasuk yang sudah dihapus lunak.
     */
    public static function forceDeleteBlockedReason(Project $project): ?string
    {
        $linked = Quotation::withTrashed()->where('project_id', $project->id)->exists()
            || Invoice::withTrashed()->where('project_id', $project->id)->exists();

        return $linked ? 'Tidak bisa dihapus permanen: proyek masih punya penawaran atau invoice.' : null;
    }

    public static function getRelations(): array
    {
        return [
            QuotationsRelationManager::class,
            ProjectAdditionsRelationManager::class,
            ProjectReductionsRelationManager::class,
            ProjectPaymentsRelationManager::class,
            ProjectExpensesRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'view' => ViewProject::route('/{record}'),
            'edit' => EditProject::route('/{record}/edit'),
            'laba-rugi' => ProjectProfitLoss::route('/{record}/laba-rugi'),
        ];
    }
}
