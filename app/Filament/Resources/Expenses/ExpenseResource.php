<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Filament\Forms\MoneyInput;
use App\Models\Expense;
use App\Models\NotaDinasDetail;
use App\Models\PaymentMethodAccount;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Dasar tiga menu pengeluaran. Semua memakai tabel expenses, dibedakan oleh kolom type.
 */
abstract class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengeluaran';

    protected static ?string $recordTitleAttribute = 'number';

    abstract public static function type(): NotaDinasCategory;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::type()->value);
    }

    /**
     * @return array<int, string>
     */
    public static function detailOptions(?Expense $record, ?int $projectId = null): array
    {
        return NotaDinasDetail::query()
            ->with('notaDinas', 'project')
            ->where(fn (Builder $q) => $q
                ->whereHas('notaDinas', fn (Builder $q) => $q->where('category', static::type()->value)->where('status', NotaDinasStatus::Approved))
                ->when($projectId, fn (Builder $q) => $q->where('project_id', $projectId)))
            ->when($record, fn (Builder $q) => $q->orWhereKey($record->nota_dinas_detail_id))
            ->get()
            ->filter(fn (NotaDinasDetail $detail): bool => $detail->id === $record?->nota_dinas_detail_id || $detail->remaining() > 0.005)
            ->mapWithKeys(fn (NotaDinasDetail $detail): array => [
                $detail->id => $detail->notaDinas->number.' · '.$detail->description
                    .($detail->project ? ' · '.$detail->project->name : '')
                    .' · sisa '.Money::rupiah(Expense::remainingFor($detail, $record?->id)),
            ])
            ->all();
    }

    /** $projectId membatasi pilihan ke satu proyek (dipakai tab Pengeluaran di Proyek). */
    public static function form(Schema $schema, ?int $projectId = null): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                Select::make('nota_dinas_detail_id')
                    ->label('Rincian Nota Dinas')
                    ->options(fn (?Expense $record): array => static::detailOptions($record, $projectId))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (Set $set, $state, ?Expense $record): void {
                        $detail = filled($state) ? NotaDinasDetail::query()->find($state) : null;
                        if ($detail) {
                            $set('amount', Money::grouped(Expense::remainingFor($detail, $record?->id)));
                        }
                    })
                    ->helperText('Hanya rincian dari Nota Dinas '.static::type()->label().' yang sudah disetujui dan belum lunas.')
                    ->required()
                    ->columnSpanFull(),
                DatePicker::make('paid_on')->label('Tanggal bayar')->default(fn () => now('Asia/Jakarta')->toDateString())->required(),
                MoneyInput::make('amount')->label('Nominal')->required()
                    ->rule(fn (Get $get, ?Expense $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get, $record): void {
                        if (! Money::isAmount($value)) {
                            return;
                        }

                        $detail = NotaDinasDetail::query()->find($get('nota_dinas_detail_id'));
                        if (Money::amount($value) <= 0) {
                            $fail('Nominal harus lebih dari nol.');
                        } elseif ($detail && Money::amount($value) > Expense::remainingFor($detail, $record?->id) + 0.005) {
                            $fail('Nominal melebihi sisa '.Money::rupiah(Expense::remainingFor($detail, $record?->id)).'.');
                        }
                    }),
                Select::make('payment_method_account_id')
                    ->label('Dibayar dari metode pembayaran')
                    ->options(fn (): array => PaymentMethodAccount::query()->active()->orderBy('name')->get()
                        ->mapWithKeys(fn (PaymentMethodAccount $account): array => [
                            $account->id => $account->name.' · '.$account->bank_name.' · '.$account->account_number,
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->columnSpanFull(),
                FileUpload::make('proof_path')->label('Bukti transfer')
                    ->disk('local')->directory('expense-proofs')->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(5120)
                    ->storeFileNamesIn('proof_name')
                    ->required()
                    ->helperText('PDF atau gambar. Maksimum 5 MB.')
                    ->columnSpanFull(),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['detail.notaDinas', 'detail.project', 'detail.vendor', 'paymentMethodAccount']))
            ->defaultSort('paid_on', 'desc')
            ->emptyStateHeading('Belum ada pengeluaran '.mb_strtolower(static::type()->label()))
            ->emptyStateDescription('Catat pembayaran untuk rincian Nota Dinas yang sudah disetujui.')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('paid_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('detail.notaDinas.number')->label('Nota Dinas'),
                TextColumn::make('detail.description')->label('Keperluan')->wrap()
                    ->description(fn (Expense $record): ?string => collect([$record->detail?->project?->name, $record->detail?->vendor?->name])->filter()->implode(' · ') ?: null),
                TextColumn::make('paymentMethodAccount.name')->label('Metode pembayaran'),
                TextColumn::make('amount')->label('Nominal')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::rupiah($state))),
            ])
            ->filters([
                Filter::make('paid_on')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('paid_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('paid_on', '<=', $date))),
                SelectFilter::make('payment_method_account_id')->label('Metode pembayaran')->relationship('paymentMethodAccount', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('bukti')
                        ->label('Unduh bukti')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(fn (Expense $record): bool => filled($record->proof_path) && Storage::disk('local')->exists($record->proof_path))
                        ->action(fn (Expense $record) => Storage::disk('local')->download($record->proof_path, $record->proof_name ?: basename($record->proof_path))),
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ]);
    }
}
