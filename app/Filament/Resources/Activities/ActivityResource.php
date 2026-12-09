<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Spatie\Activitylog\Models\Activity;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationLabel = 'Log aktivitas';

    protected static ?string $modelLabel = 'log aktivitas';

    protected static ?string $pluralModelLabel = 'Log aktivitas';

    protected static string|\UnitEnum|null $navigationGroup = 'Audit';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'log-aktivitas';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Perubahan')->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->schema([
                        Placeholder::make('log_name')->label('Log')->content(fn (?Activity $record): string => (string) ($record?->log_name ?: '-')),
                        Placeholder::make('event')->label('Peristiwa')->content(fn (?Activity $record): string => (string) ($record?->event ?: '-')),
                        Placeholder::make('description')->label('Deskripsi')->content(fn (?Activity $record): string => (string) $record?->description)->columnSpanFull(),
                        Placeholder::make('subject_type')->label('Subjek')->content(fn (?Activity $record): string => (string) ($record?->subject_type ?: '-')),
                        Placeholder::make('subject_id')->label('ID subjek')->content(fn (?Activity $record): string => (string) ($record?->subject_id ?: '-')),
                        Placeholder::make('causer')->label('Oleh')->content(fn (?Activity $record): string => (string) ($record?->causer?->name ?? 'Sistem')),
                        Placeholder::make('created_at')->label('Waktu')->content(fn (?Activity $record): string => $record?->created_at?->format('d M Y H:i') ?? '-'),
                        Placeholder::make('properties')
                            ->label('Detail')
                            ->content(function (?Activity $record): HtmlString {
                                $state = $record?->properties;

                                if ($state instanceof Collection) {
                                    $state = $state->toArray();
                                }

                                $encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

                                return new HtmlString('<pre class="text-xs whitespace-pre-wrap">'.e($encoded === false || $encoded === 'null' ? '-' : $encoded).'</pre>');
                            })
                            ->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('event')->label('Peristiwa')->badge()->placeholder('-'),
                TextColumn::make('description')->label('Deskripsi')->wrap()->searchable(),
                TextColumn::make('subject_type')->label('Subjek')->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-')->wrap(),
                TextColumn::make('causer.name')->label('Oleh')->placeholder('Sistem')->wrap(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'view' => ViewActivity::route('/{record}'),
        ];
    }
}
