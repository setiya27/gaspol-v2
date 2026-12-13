<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('gaspol_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('registration_code', 40)->unique();
            $table->string('research_topic', 191);
            $table->text('publication_plan');
            $table->string('target_venue', 191)->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['period_id', 'student_id'], 'registrations_period_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
