<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('slug')->unique(); // Slug pour les URLs SEO-friendly
            $table->text('description');
            $table->string('location');
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->decimal('price_per_night', 10, 2);
            $table->enum('space_type', ['appartement', 'villa', 'maison', 'chalet', 'studio', 'loft', 'penthouse', 'bureau', 'salle']);
            $table->integer('bedrooms')->default(1);
            $table->integer('bathrooms')->default(1);
            $table->integer('max_guests')->default(2);
            $table->json('amenities')->nullable();
            $table->string('featured_image')->nullable(); // Image principale (une seule)
            $table->float('rating')->default(0);
            $table->integer('review_count')->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'inactive'])->default('pending');
            $table->timestamps();
            
            // Index pour optimiser les recherches
            $table->index(['location']);
            $table->index(['space_type']);
            $table->index(['status', 'created_at']);
            $table->index(['price_per_night']);
            $table->index(['rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spaces');
    }
};