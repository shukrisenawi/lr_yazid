<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_banners', function (Blueprint $table) {
            $table->boolean('youtube_autoplay')->default(true);
            $table->boolean('youtube_sound')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('homepage_banners', function (Blueprint $table) {
            $table->dropColumn(['youtube_autoplay', 'youtube_sound']);
        });
    }
};
