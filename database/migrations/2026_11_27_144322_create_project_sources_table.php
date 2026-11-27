<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // text, url, pdf, image, web_search
            $table->text('raw_input')->nullable(); // URL, file path, or raw notes
            $table->longText('extracted_data')->nullable(); // Parsed text or JSON snippet
            $table->string('status')->default('parsed'); // parsed, blocked, failed
            $table->string('status_note')->nullable(); // e.g., "Instagram blocked scraping - paste bio manually"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_sources');
    }
};