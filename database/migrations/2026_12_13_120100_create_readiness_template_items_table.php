<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readiness_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('readiness_templates')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('label', 191);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['template_id', 'code'], 'readiness_tpl_items_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readiness_template_items');
    }
};
