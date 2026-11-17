<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deposit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deposit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('waste_category_id')->constrained()->restrictOnDelete();
            $table->decimal('estimated_weight', 8, 2);
            $table->decimal('actual_weight', 8, 2)->nullable();
            $table->unsignedInteger('points_per_kg');
            $table->unsignedInteger('points')->default(0);
            $table->timestamps();

            $table->unique(['deposit_id', 'waste_category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_items');
    }
};
