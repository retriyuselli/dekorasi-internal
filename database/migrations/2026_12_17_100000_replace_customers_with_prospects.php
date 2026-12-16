<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Prospek menjadi satu-satunya data klien. Proyek langsung menunjuk prospek,
// dan prospek yang sudah punya proyek berstatus Deal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('prospect_id')->nullable()->after('company_id')->constrained()->restrictOnDelete();
        });

        // Pelanggan yang belum pernah dikonversi dari prospek disalin menjadi prospek.
        $prospectIds = [];

        foreach (DB::table('customers')->get() as $customer) {
            $prospectId = DB::table('prospects')->where('customer_id', $customer->id)->value('id');

            if (! $prospectId) {
                $prospectId = DB::table('prospects')->insertGetId([
                    'company_id' => $customer->company_id,
                    'name' => $customer->name,
                    'type' => $customer->type,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'address' => $customer->address,
                    'status' => 'tertarik',
                    'notes' => $customer->notes,
                    'created_at' => $customer->created_at,
                    'updated_at' => $customer->updated_at,
                ]);
            }

            $prospectIds[$customer->id] = $prospectId;
        }

        foreach ($prospectIds as $customerId => $prospectId) {
            DB::table('projects')->where('customer_id', $customerId)->update(['prospect_id' => $prospectId]);
        }

        // Prospek yang sudah punya proyek berstatus Deal; sisanya kembali ke status terbuka.
        DB::table('prospects')->where('status', 'menjadi_pelanggan')->update(['status' => 'tertarik']);
        DB::table('prospects')
            ->whereIn('id', DB::table('projects')->whereNotNull('prospect_id')->select('prospect_id'))
            ->update(['status' => 'deal']);

        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });

        Schema::table('prospects', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropUnique(['customer_id']);
            $table->dropColumn('customer_id');
        });

        Schema::dropIfExists('customers');
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak bisa dibalik. Pelanggan sudah digabung ke prospek.');
    }
};
