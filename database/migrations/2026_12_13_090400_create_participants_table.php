<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('gaspol_periods')->cascadeOnDelete();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('enrolled_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('mbkm_reported_at')->nullable();
            $table->text('mbkm_report_note')->nullable();
            $table->timestamp('last_progress_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['period_id', 'student_id'], 'participants_period_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
