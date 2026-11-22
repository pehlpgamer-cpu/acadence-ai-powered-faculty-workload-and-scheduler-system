<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workload_policy_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('faculty_designation_id')->constrained()->restrictOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('teaching_limit', 10, 2);
            $table->decimal('research_limit', 10, 2);
            $table->string('teaching_unit', 40);
            $table->string('research_unit', 40);
            $table->text('credit_conversion_rules')->nullable();
            $table->timestamp('created_at');
            $table->index(['academic_term_id', 'faculty_designation_id', 'id'], 'workload_policy_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workload_policy_revisions');
    }
};
