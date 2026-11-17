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
        Schema::table('waste_categories', function (Blueprint $table) {
            $table->text('examples')->nullable()->after('description');
            $table->text('cleaning_guide')->nullable()->after('sorting_guide');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('waste_categories', function (Blueprint $table) {
            $table->dropColumn(['examples', 'cleaning_guide']);
        });
    }
};
