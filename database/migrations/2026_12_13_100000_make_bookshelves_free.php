<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEEDED_SHELF_COUNT = 5;

    public function up(): void
    {
        DB::table('books')->update(['bookshelf_id' => null, 'shelf_position' => null]);
        DB::table('bookshelves')->delete();

        Schema::table('bookshelves', function (Blueprint $table) {
            $table->dropColumn(['grouping', 'group_keys', 'is_catch_all']);
        });

        $now = now();

        DB::table('bookshelves')->insert(array_map(fn (int $position) => [
            'name' => 'Prateleira '.($position + 1),
            'position' => $position,
            'created_at' => $now,
            'updated_at' => $now,
        ], range(0, self::SEEDED_SHELF_COUNT - 1)));
    }

    /** Restores the columns only; the grouped shelves and their books are not rebuilt. */
    public function down(): void
    {
        Schema::table('bookshelves', function (Blueprint $table) {
            $table->string('grouping')->nullable();
            $table->json('group_keys')->nullable();
            $table->boolean('is_catch_all')->default(false);
        });
    }
};
