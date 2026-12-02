<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->string('home_template', 30)->default('executive')->change();
        });

        // Replace retired designs without changing branding, content or commerce.
        DB::table('website_settings')->whereIn('home_template', [
            'classic', 'minimal', 'editorial', 'spotlight', 'catalog', 'boutique',
            'showcase', 'discovery', 'magazine', 'compact', 'go_signature', 'go_runway',
        ])->update([
            'home_template' => 'executive',
            'version' => DB::raw('version + 1'),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->string('home_template', 30)->default('classic')->change();
        });
        // Never overwrite a design selected after the migration.
    }
};
