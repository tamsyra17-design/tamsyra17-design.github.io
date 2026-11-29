<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Home page hero slider: a background photo with bilingual text and up to two
 * buttons per slide, managed in the admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table): void {
            $table->id();
            $table->string('image_path');
            $table->json('badge')->nullable();
            $table->json('title');
            $table->json('subtitle')->nullable();
            $table->json('primary_label')->nullable();
            $table->string('primary_url')->nullable();
            $table->json('secondary_label')->nullable();
            $table->string('secondary_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
