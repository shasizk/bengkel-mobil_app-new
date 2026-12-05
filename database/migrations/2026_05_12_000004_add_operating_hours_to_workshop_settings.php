<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('workshop_settings', function (Blueprint $table) {
            $table->string('open_time', 5)->default('08:00')->after('is_open');
            $table->string('close_time', 5)->default('17:00')->after('open_time');
        });

        // Update existing record with config defaults
        DB::table('workshop_settings')
            ->where('id', 1)
            ->update([
                'open_time' => config('workshop.open_time', '08:00'),
                'close_time' => config('workshop.close_time', '17:00'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workshop_settings', function (Blueprint $table) {
            $table->dropColumn(['open_time', 'close_time']);
        });
    }
};
