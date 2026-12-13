<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nim', 30)->unique();
            $table->string('program_studi', 100)->default('Teknik Informatika S1');
            $table->unsignedSmallInteger('angkatan')->index();
            $table->unsignedTinyInteger('semester');
            $table->string('kelas', 30)->nullable()->index();
            $table->string('institution_email', 191)->nullable();
            $table->string('phone', 30)->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->string('graduation_status', 30)->nullable();
            $table->date('graduated_at')->nullable();
            $table->boolean('is_on_time_graduation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
