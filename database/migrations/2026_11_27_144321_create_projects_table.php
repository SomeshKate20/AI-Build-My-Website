<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('business_name');
            $table->string('city');
            $table->string('status')->default('draft'); // draft, needs_clarification, published
            $table->string('theme')->default('modern'); // modern, warm, minimal
            $table->json('selected_place')->nullable(); // Stores chosen business from disambiguation
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};