<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->unsignedSmallInteger('servings');
            $table->timestamps();

            $table->index('user_id');
            $table->index('category_id');
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};