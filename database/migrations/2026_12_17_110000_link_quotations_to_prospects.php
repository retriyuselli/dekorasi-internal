<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Penawaran dibuat untuk prospek. Proyek belum wajib saat penawaran dibuat;
// proyek dibuat setelah penawaran disetujui.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->foreignId('prospect_id')->nullable()->after('company_id')->constrained()->restrictOnDelete();
        });

        DB::table('quotations')
            ->whereNotNull('project_id')
            ->update([
                'prospect_id' => DB::raw('(select projects.prospect_id from projects where projects.id = quotations.project_id)'),
            ]);

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropForeign(['prospect_id']);
            $table->foreignId('prospect_id')->nullable(false)->change();
            $table->foreign('prospect_id')->references('id')->on('prospects')->restrictOnDelete();

            $table->dropForeign(['project_id']);
            $table->foreignId('project_id')->nullable()->change();
            $table->foreign('project_id')->references('id')->on('projects')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak bisa dibalik.');
    }
};
