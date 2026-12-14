<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('spine_ratio');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->float('spine_ratio')->nullable();
        });
    }
};
