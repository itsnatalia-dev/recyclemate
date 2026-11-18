<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('cancelled_at');
        });

        // Legacy verified deposits have no exact verification timestamp.
        // The last update is the closest approximation available.
        DB::table('deposits')
            ->whereIn('status', ['verified', 'completed'])
            ->whereNull('verified_at')
            ->update(['verified_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn('verified_at');
        });
    }
};
