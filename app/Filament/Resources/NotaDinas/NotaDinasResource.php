<?php

namespace App\Filament\Resources\NotaDinas;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Enums\PaymentStage;
use App\Filament\Forms\MoneyInput;
use App\Filament\Resources\NotaDinas\Pages\CreateNotaDinas;
use App\Filament\Resources\NotaDinas\Pages\EditNotaDinas;
use App\Filament\Resources\NotaDinas\Pages\ListNotaDinas;
use App\Models\NotaDinas;
use App\Models\Project;
use App\Models\Vendor;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NotaDinasResource extends Resource
{
    protected static ?string $model = NotaDinas::class;

    protected static ?string $slug = 'nota-dinas';

    protected static ?string $navigationLabel = 'Nota Dinas';

    protected static ?string $modelLabel = 'Nota Dinas';

    protected static ?string $pluralModelLabel = 'Nota Dinas';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengeluaran';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'number';

    /**
     * Badge = Nota Dinas yang menunggu keputusan.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = NotaDinas::query()->where('status', NotaDinasStatus::Submitted)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu persetujuan';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->disabled(fn (?NotaDinas $record): bool => $record !== null && ! $record->isDraft())
            ->columns(1)
            ->components([
                Section::make('Data Nota Dinas')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        DatePicker::make('date')->label('Tanggal')->default(fn () => now('Asia/Jakarta')->toDateString())->required(),
                        Select::make('category')->label('Kategori')->options(NotaDinasCategory::options())->native(false)->live()->required()
                            ->helperText('Menentukan menu pengeluaran yang membayarnya.'),
                        TextInput::make('subject')->label('Perihal')->required()->maxLength(255)->columnSpanFull()
                            ->helperText('Contoh: Pembayaran DP vendor untuk Resepsi Rina & Andika'),
                        Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                        FileUpload::make('attachment_path')->label('Lampiran')
                            ->disk('local')->directory('nota-dinas')->visibility('private')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(5120)
                            ->storeFileNamesIn('attachment_name')
                            ->helperText('Opsional. PDF atau gambar, maksimum 5 MB.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Rincian')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->schema([
                        Repeater::make('details')
                            ->relationship()
                            ->label('Baris')
                            ->orderColumn('sort')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Tambah baris')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['description'] ?? null)
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('description')->label('Keperluan')->required()->maxLength(255)->columnSpanFull(),
                                Select::make('project_id')->label('Proyek')
                                    ->options(fn (): array => Project::query()->orderByDesc('event_date')->get()
                                        ->mapWithKeys(fn (Project $project): array => [$project->id => $project->code.' · '.$project->name])
                                        ->all())
                                    ->searchable()->native(false)
                                    ->visible(fn (Get $get): bool => $get('../../category') === NotaDinasCategory::Project->value)
                                    ->required(fn (Get $get): bool => $get('../../category') === NotaDinasCategory::Project->value),
                                Select::make('vendor_id')->label('Vendor')->relationship('vendor', 'name')->searchable()->preload()->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, $state): void {
                                        $vendor = filled($state) ? Vendor::query()->find($state) : null;
                                        // Rekening yang sudah diketik tidak ditimpa bila vendor belum punya data bank.
                                        if ($vendor && filled($vendor->account_number)) {
                                            $set('bank_name', $vendor->bank_name);
                                            $set('account_number', $vendor->account_number);
                                            $set('account_name', $vendor->account_holder);
                                        }
                                    })
                                    ->helperText('Rekening tujuan terisi dari data bank vendor.'),
                                MoneyInput::make('amount')->label('Jumlah')->required()
                                    ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                        if (Money::isAmount($value) && Money::amount($value) <= 0) {
                                            $fail('Jumlah harus lebih dari nol.');
                                        }
                                    }),
                                Select::make('stage')->label('Tahap')->options(PaymentStage::options())->native(false),
                                TextInput::make('invoice_number')->label('Nomor invoice vendor')->maxLength(100),
                                FileUpload::make('invoice_path')->label('File invoice')
                                    ->disk('local')->directory('nota-dinas-invoices')->visibility('private')
                                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(5120)
                                    ->storeFileNamesIn('invoice_name'),
                                TextInput::make('bank_name')->label('Bank tujuan')->maxLength(100),
                                TextInput::make('account_number')->label('Nomor rekening tujuan')->maxLength(50),
                                TextInput::make('account_name')->label('Atas nama')->maxLength(150),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('requester')->withSum('details', 'amount'))
            ->defaultSort('date', 'desc')
            ->emptyStateHeading('Belum ada Nota Dinas')
            ->emptyStateDescription('Setiap uang keluar diajukan lewat Nota Dinas dan disetujui Direktur.')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('category')->label('Kategori')->badge()->formatStateUsing(fn (NotaDinasCategory $state): string => $state->label()),
                TextColumn::make('subject')->label('Perihal')->searchable()->wrap(),
                TextColumn::make('requester.name')->label('Pengaju')->placeholder('—'),
                TextColumn::make('details_sum_amount')->label('Total')->alignEnd()->formatStateUsing(fn ($state): string => Money::rupiah($state ?? 0)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (NotaDinasStatus $state): string => $state->label())
                    ->color(fn (NotaDinasStatus $state): string => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(NotaDinasStatus::options()),
                SelectFilter::make('category')->label('Kategori')->options(NotaDinasCategory::options()),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label(fn (NotaDinas $record): string => $record->isDraft() ? 'Ubah' : 'Lihat'),
                    // Disembunyikan langsung: Shield melewati policy untuk Super Admin.
                    DeleteAction::make()->visible(fn (NotaDinas $record): bool => $record->isDraft()),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotaDinas::route('/'),
            'create' => CreateNotaDinas::route('/create'),
            'edit' => EditNotaDinas::route('/{record}/edit'),
        ];
    }
}
