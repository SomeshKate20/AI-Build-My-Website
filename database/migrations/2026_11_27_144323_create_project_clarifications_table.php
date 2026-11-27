<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_clarifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // disambiguation, conflict, missing_info
            $table->string('field_key'); // e.g., "business_identity", "phone", "hours"
            $table->text('question');
            $table->json('options')->nullable(); // Array of candidate values/places
            $table->text('user_answer')->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_clarifications');
    }
};