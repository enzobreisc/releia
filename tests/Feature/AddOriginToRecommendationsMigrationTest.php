<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const ORIGIN_THROWAWAY_CONNECTION = 'throwaway_origin';

beforeEach(function () {
    $this->originalConnection = config('database.default');
    $this->throwawayFile = sys_get_temp_dir().'/releia-origin-'.uniqid('', true).'.sqlite';
    touch($this->throwawayFile);

    config([
        'database.connections.'.ORIGIN_THROWAWAY_CONNECTION => [
            'driver' => 'sqlite',
            'database' => $this->throwawayFile,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => ORIGIN_THROWAWAY_CONNECTION,
    ]);
    DB::purge(ORIGIN_THROWAWAY_CONNECTION);
});

afterEach(function () {
    DB::disconnect(ORIGIN_THROWAWAY_CONNECTION);
    config(['database.default' => $this->originalConnection]);
    @unlink($this->throwawayFile);
});

function originMigration(string $name): Migration
{
    return require database_path('migrations/'.$name.'.php');
}

test('the origin column is added to recommendations and removed again, keeping the rows', function () {
    $createRecommendations = originMigration('2026_10_15_500000_create_recommendations_table');
    $addOrigin = originMigration('2026_12_14_140000_add_origin_to_recommendations_table');
    $createRecommendations->up();
    originMigration('2026_11_25_100000_make_based_on_book_id_nullable_on_recommendations_table')->up();
    DB::connection(ORIGIN_THROWAWAY_CONNECTION)->table('recommendations')->insert([
        'title' => 'Torto Arado',
        'reason' => 'Sugerido pelo assistente',
        'status' => 'new',
        'created_at' => now(),
    ]);

    $addOrigin->up();

    expect(Schema::hasColumn('recommendations', 'origin'))->toBeTrue()
        ->and(DB::connection(ORIGIN_THROWAWAY_CONNECTION)->table('recommendations')->value('origin'))->toBeNull();

    $addOrigin->down();

    expect(Schema::hasColumn('recommendations', 'origin'))->toBeFalse()
        ->and(DB::connection(ORIGIN_THROWAWAY_CONNECTION)->table('recommendations')->count())->toBe(1);
});
