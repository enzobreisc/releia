<?php

use App\Services\SpineColor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('spine_color', 7)->nullable();
        });

        $spineColor = new SpineColor;

        DB::table('books')->whereNotNull('cover_path')->orderBy('id')->each(function (object $book) use ($spineColor) {
            $contents = rescue(fn () => Storage::disk('local')->get($book->cover_path), null, report: false);

            if ($contents === null) {
                return;
            }

            DB::table('books')->where('id', $book->id)->update(['spine_color' => $spineColor->fromImage($contents)]);
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('spine_color');
        });
    }
};
