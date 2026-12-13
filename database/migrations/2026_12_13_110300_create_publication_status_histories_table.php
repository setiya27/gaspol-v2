<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->foreignId('from_status_id')->nullable()->constrained('publication_statuses')->nullOnDelete();
            $table->foreignId('to_status_id')->constrained('publication_statuses');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('document_version_id')->nullable()->constrained('document_versions')->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_status_histories');
    }
};
