<?php

use App\Services\SpineColor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $spineColor = new SpineColor;

        DB::table('books')
            ->whereNull('spine_color')
            ->whereNotNull('cover_path')
            ->eachById(function (object $book) use ($spineColor) {
                $contents = rescue(fn () => Storage::disk('local')->get($book->cover_path), null, report: false);
                $color = $contents === null ? null : $spineColor->fromImage($contents);

                if ($color !== null) {
                    DB::table('books')->where('id', $book->id)->update(['spine_color' => $color]);
                }
            });
    }

    /** Backfilled colors stay on rollback: the covers they came from are not touched. */
    public function down(): void {}
};
