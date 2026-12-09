<?php

namespace App\Filament\Resources\Projects;

use App\Enums\EventType;
use App\Enums\ProjectStatus;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Models\Project;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static ?string $navigationLabel = 'Proyek';

    protected static ?string $modelLabel = 'proyek';

    protected static ?string $pluralModelLabel = 'Proyek';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan & Proyek';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data acara')->icon(Heroicon::OutlinedCalendarDays)
                    ->description('Setiap proyek terhubung dengan satu pelanggan dan satu tanggal acara.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama acara')
                            ->required()
                            ->maxLength(255),
                        Select::make('customer_id')
                            ->label('Pelanggan')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        Select::make('event_type')
                            ->label('Jenis acara')
                            ->options(EventType::options())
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
                            ->default(ProjectStatus::New->value)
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data acara')->icon(Heroicon::OutlinedCalendarDays)
                    ->schema([
                        TextEntry::make('code')->label('Kode'),
                        TextEntry::make('name')->label('Nama acara'),
                        TextEntry::make('customer.name')
                            ->label('Pelanggan')
                            ->url(fn (Project $record): ?string => $record->customer
                                ? CustomerResource::getUrl('view', ['record' => $record->customer])
                                : null),
                        TextEntry::make('event_type')
                            ->label('Jenis acara')
                            ->badge()
                            ->formatStateUsing(fn (EventType $state): string => $state->label()),
                        TextEntry::make('event_date')->label('Tanggal acara')->date('d M Y'),
                        TextEntry::make('venue')->label('Lokasi acara')->placeholder('—'),
                        TextEntry::make('projectManager.name')->label('Penanggung jawab')->placeholder('Belum ditentukan'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (ProjectStatus $state): string => $state->label())
                            ->color(fn (ProjectStatus $state): string => $state->color()),
                        TextEntry::make('address')->label('Alamat')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('notes')->label('Catatan')->placeholder('—')->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('event_date')
            ->columns([
                TextColumn::make('event_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('name')->label('Acara')->searchable()->wrap(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable()->wrap(),
                TextColumn::make('event_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (EventType $state): string => $state->label()),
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
                SelectFilter::make('event_type')->label('Jenis acara')->options(EventType::options()),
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
                ]),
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
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'view' => ViewProject::route('/{record}'),
            'edit' => EditProject::route('/{record}/edit'),
        ];
    }
}
