<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->unique()->constrained('participants')->cascadeOnDelete();
            $table->string('research_topic', 191);
            $table->string('research_field', 120)->nullable();
            $table->text('abstract_summary')->nullable();
            $table->string('target_output_type', 60)->default('jurnal_nasional_sinta');
            $table->date('target_submission_date')->nullable();
            $table->date('target_acceptance_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_profiles');
    }
};
