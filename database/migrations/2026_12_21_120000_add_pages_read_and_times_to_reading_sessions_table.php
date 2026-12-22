<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reading_sessions', function (Blueprint $table) {
            $table->unsignedInteger('pages_read')->default(0)->after('page_to');
            $table->boolean('is_reread')->default(false)->after('pages_read');
            $table->dateTime('started_at')->nullable()->after('minutes');
            $table->dateTime('ended_at')->nullable()->after('started_at');
        });

        DB::table('reading_sessions')->update(['pages_read' => DB::raw('MAX(page_to - page_from + 1, 0)')]);
    }

    public function down(): void
    {
        Schema::table('reading_sessions', function (Blueprint $table) {
            $table->dropColumn(['pages_read', 'is_reread', 'started_at', 'ended_at']);
        });
    }
};
