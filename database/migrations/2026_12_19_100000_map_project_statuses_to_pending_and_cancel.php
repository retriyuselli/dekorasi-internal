<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')->whereIn('status', ['baru', 'dikonfirmasi'])->update(['status' => 'pending']);
        DB::table('projects')->where('status', 'dibatalkan')->update(['status' => 'cancel']);
    }

    public function down(): void
    {
        DB::table('projects')->where('status', 'pending')->update(['status' => 'baru']);
        DB::table('projects')->where('status', 'cancel')->update(['status' => 'dibatalkan']);
    }
};
