<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_banners', function (Blueprint $table) {
            $table->string('background_theme', 20)->default('blue-white')->change();
            $table->string('gradient_start', 7)->nullable();
            $table->string('gradient_end', 7)->nullable();
        });
        DB::table('homepage_banners')->where('background_theme', 'sunshine')->update(['background_theme' => 'blue-white']);
    }

    public function down(): void
    {
        DB::table('homepage_banners')->whereIn('background_theme', ['blue-white', 'custom'])->update(['background_theme' => 'sunshine']);
        Schema::table('homepage_banners', function (Blueprint $table) {
            $table->dropColumn(['gradient_start', 'gradient_end']);
            $table->string('background_theme', 20)->default('sunshine')->change();
        });
    }
};
