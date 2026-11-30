<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('issued_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Automatically issued invoices have no administrator; preserve their audit history.
    }
};
