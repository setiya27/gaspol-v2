<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readiness_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('readiness_checklist_id')->constrained('readiness_checklists')->cascadeOnDelete();
            $table->foreignId('template_item_id')->nullable()->constrained('readiness_template_items')->nullOnDelete();
            $table->string('item_code_snapshot', 30);
            $table->string('item_label_snapshot', 191);
            $table->text('item_description_snapshot')->nullable();
            $table->boolean('is_required_snapshot')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->boolean('is_fulfilled')->default(false);
            $table->text('student_evidence_note')->nullable();
            $table->foreignId('document_version_id')->nullable()->constrained('document_versions')->nullOnDelete();
            $table->text('reviewer_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readiness_items');
    }
};
