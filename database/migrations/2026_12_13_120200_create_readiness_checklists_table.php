<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readiness_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignId('publication_id')->nullable()->constrained('publications')->nullOnDelete();
            $table->foreignId('template_id')->constrained('readiness_templates');
            $table->string('status', 30)->default('not_evaluated')->index();
            $table->text('recommendation_notes')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamp('mbkm_reported_at')->nullable();
            $table->text('mbkm_notes')->nullable();
            $table->timestamps();

            $table->index(['participant_id', 'status'], 'readiness_chk_participant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readiness_checklists');
    }
};
