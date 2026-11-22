<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 32);
            $table->foreignUuid('room_type_id'); // FK: 2026_11_23_000000_add_deferred_domain_foreign_keys
            $table->foreignUuid('building_id')->constrained('buildings')->restrictOnDelete();
            $table->unique(['building_id', 'name']);
            $table->softDeletesDatetime();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
