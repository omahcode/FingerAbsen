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
        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->foreignId('device_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('attendance_logs')->whereNull('device_id')->exists()) {
            throw new RuntimeException('Cannot require a device for attendance logs while manual attendance entries without a device exist.');
        }

        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->foreignId('device_id')->nullable(false)->change();
        });
    }
};
