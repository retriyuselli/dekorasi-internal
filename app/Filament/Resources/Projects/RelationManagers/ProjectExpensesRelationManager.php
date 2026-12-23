<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Filament\Resources\Expenses\ProjectExpenseResource;
use App\Models\Expense;
use App\Models\NotaDinasDetail;
use App\Models\Project;
use App\Support\Money;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Pengeluaran proyek ini. Form dan aturan sama dengan menu Pengeluaran Proyek.
 */
class ProjectExpensesRelationManager extends RelationManager
{
    protected static string $relationship = 'expenses';

    protected static ?string $title = 'Pengeluaran';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedReceiptRefund;

    /**
     * Rincian ND Proyek yang sudah disetujui untuk proyek ini tapi belum lunas.
     *
     * @return Collection<int, NotaDinasDetail>
     */
    public static function unpaidDetails(Project $project): Collection
    {
        return NotaDinasDetail::query()
            ->with('notaDinas', 'vendor')
            ->where('project_id', $project->getKey())
            ->whereHas('notaDinas', fn (Builder $q) => $q->where('category', NotaDinasCategory::Project->value)->where('status', NotaDinasStatus::Approved))
            ->get()
            ->filter(fn (NotaDinasDetail $detail): bool => $detail->remaining() > 0.005)
            ->values();
    }

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->can('create', Expense::class) ?? false);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = static::unpaidDetails($ownerRecord)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'warning';
    }

    public static function getBadgeTooltip(Model $ownerRecord, string $pageClass): ?string
    {
        return 'Rincian Nota Dinas disetujui yang belum lunas';
    }

    public function form(Schema $schema): Schema
    {
        return ProjectExpenseResource::form($schema, (int) $this->getOwnerRecord()->getKey());
    }

    public function table(Table $table): Table
    {
        return ProjectExpenseResource::table($table)
            ->description(fn (): string|HtmlString => $this->unpaidSummary())
            ->emptyStateDescription('Pembayaran vendor untuk proyek ini dicatat dari rincian Nota Dinas Proyek yang sudah disetujui.')
            ->headerActions([
                CreateAction::make()
                    ->label('Catat pembayaran')
                    ->modalHeading('Catat pembayaran proyek')
                    // Relasi lewat rincian ND (has-many-through), jadi simpan langsung.
                    ->using(fn (array $data): Expense => Expense::query()->create($data + ['type' => NotaDinasCategory::Project->value])),
            ]);
    }

    private function unpaidSummary(): string|HtmlString
    {
        $details = static::unpaidDetails($this->getOwnerRecord());
        if ($details->isEmpty()) {
            return 'Semua rincian Nota Dinas yang disetujui untuk proyek ini sudah lunas.';
        }

        $rows = $details->take(8)->map(fn (NotaDinasDetail $detail): string => '<li>'.e($detail->notaDinas->number)
            .' · '.e($detail->description)
            .($detail->vendor ? ' · '.e($detail->vendor->name) : '')
            .' · sisa '.e(Money::rupiah($detail->remaining())).'</li>')->implode('');
        $more = $details->count() > 8 ? '<li>… dan '.($details->count() - 8).' rincian lain</li>' : '';

        return new HtmlString('<div class="text-sm"><p class="font-semibold text-warning-600 dark:text-warning-400">Belum dibayar: '
            .$details->count().' rincian · '.e(Money::rupiah($details->sum(fn (NotaDinasDetail $detail): float => $detail->remaining()))).'</p>'
            .'<ul class="mt-1 list-disc ps-5 text-gray-600 dark:text-gray-300">'.$rows.$more.'</ul></div>');
    }
}
