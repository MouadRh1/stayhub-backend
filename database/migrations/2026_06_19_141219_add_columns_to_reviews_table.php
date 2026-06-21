<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            // Vérifier si la colonne n'existe pas déjà
            if (!Schema::hasColumn('reviews', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('comment');
            }
            
            if (!Schema::hasColumn('reviews', 'response')) {
                $table->text('response')->nullable()->after('is_verified');
            }
            
            if (!Schema::hasColumn('reviews', 'response_date')) {
                $table->timestamp('response_date')->nullable()->after('response');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'response', 'response_date']);
        });
    }
};