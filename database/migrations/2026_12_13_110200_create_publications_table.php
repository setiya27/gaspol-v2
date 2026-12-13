<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignId('research_profile_id')->nullable()->constrained('research_profiles')->nullOnDelete();
            $table->string('title', 191);
            $table->string('output_category', 60)->default('artikel_jurnal');
            $table->string('venue_name', 191);
            $table->string('venue_type', 40)->default('jurnal_nasional');
            $table->string('publisher', 150)->nullable();
            $table->string('venue_url', 500)->nullable();
            $table->string('claimed_indexation', 80)->nullable();
            $table->string('authorship_role', 30)->default('first_author');
            $table->text('co_authors')->nullable();
            $table->decimal('similarity_percentage', 5, 2)->nullable();
            $table->date('target_date')->nullable();
            $table->date('submitted_at')->nullable();
            $table->date('accepted_at')->nullable();
            $table->date('published_at')->nullable();
            $table->string('article_url', 500)->nullable();
            $table->foreignId('publication_status_id')->constrained('publication_statuses');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['participant_id', 'publication_status_id'], 'pub_participant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
