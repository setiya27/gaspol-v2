<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaspol_periods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('academic_year', 20);
            $table->string('semester_type', 16)->default('ganjil');
            $table->dateTime('registration_open_at');
            $table->dateTime('registration_close_at');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('quota')->nullable();
            $table->unsignedTinyInteger('min_semester')->nullable();
            $table->decimal('min_gpa', 3, 2)->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->boolean('is_archived')->default(false)->index();
            $table->timestamp('archived_at')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gaspol_periods');
    }
};
