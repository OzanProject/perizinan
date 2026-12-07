<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dinas_id')->constrained('dinas')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->string('paper_size', 20)->default('F4');
            $table->string('orientation', 20)->default('portrait');
            $table->boolean('use_border')->default(false);
            $table->string('border_type', 30)->nullable();
            $table->longText('template_html');
            $table->string('template_word_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_presets');
    }
};
