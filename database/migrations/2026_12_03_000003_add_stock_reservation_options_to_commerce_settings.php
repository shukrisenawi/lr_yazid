<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commerce_settings', function (Blueprint $table) {
            $table->string('reservation_mode')->default('minutes');
            $table->unsignedSmallInteger('reservation_days')->nullable();
            $table->date('reservation_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commerce_settings', function (Blueprint $table) {
            $table->dropColumn(['reservation_mode', 'reservation_days', 'reservation_until']);
        });
    }
};
