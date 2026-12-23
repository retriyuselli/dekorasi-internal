<?php

namespace App\Models;

use App\Enums\OtherIncomeCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Baris pemasukan gabungan (hanya baca): pembayaran proyek ditambah pendapatan lain.
 * Kunci baris = sumber + id, karena id kedua tabel bisa sama.
 */
class IncomeEntry extends Model
{
    public const SOURCE_PROJECT = 'proyek';

    public const SOURCE_OTHER = 'lain';

    protected $table = 'income_entries';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'category' => OtherIncomeCategory::class,
        ];
    }

    public function newQuery(): Builder
    {
        return parent::newQuery()->fromSub(self::unionQuery(), $this->getTable());
    }

    public static function unionQuery(): QueryBuilder
    {
        $projects = DB::table('project_payments')
            ->join('projects', 'projects.id', '=', 'project_payments.project_id')
            ->whereNull('projects.deleted_at')
            ->selectRaw("project_payments.id as id, '".self::SOURCE_PROJECT."' as source, project_payments.paid_on as date, project_payments.amount as amount, project_payments.payment_method_account_id as payment_method_account_id, projects.code as reference, projects.name as title, project_payments.name as party, NULL as category, project_payments.project_id as project_id");

        $others = DB::table('other_incomes')
            ->whereNull('deleted_at')
            ->selectRaw("id, '".self::SOURCE_OTHER."' as source, received_on as date, amount, payment_method_account_id, number as reference, description as title, NULL as party, category, NULL as project_id");

        return $projects->unionAll($others);
    }

    public function sourceLabel(): string
    {
        return $this->source === self::SOURCE_PROJECT ? 'Pembayaran proyek' : 'Pendapatan lain';
    }

    /**
     * @return BelongsTo<PaymentMethodAccount, $this>
     */
    public function paymentMethodAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentMethodAccount::class);
    }
}
