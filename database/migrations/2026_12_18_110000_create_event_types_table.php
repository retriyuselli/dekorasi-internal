<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // Slug sama dengan nilai lama di projects.event_type, jadi data proyek tidak berubah.
        DB::table('event_types')->insert([
            ['name' => 'Pernikahan', 'slug' => 'pernikahan', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Gathering', 'slug' => 'gathering', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pameran', 'slug' => 'pameran', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Lainnya', 'slug' => 'lainnya', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('event_types');
    }
};
