<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->string('documentable_type', 160);
            $table->unsignedBigInteger('documentable_id');
            $table->unsignedInteger('version_number')->default(1);
            $table->string('category', 40)->index();
            $table->string('title', 191);
            $table->string('original_filename', 191)->nullable();
            $table->string('stored_path', 255)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_latest')->default(true);
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id'], 'doc_versions_documentable_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
