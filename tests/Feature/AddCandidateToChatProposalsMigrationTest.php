<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const THROWAWAY_CONNECTION = 'throwaway_candidate';

beforeEach(function () {
    $this->originalConnection = config('database.default');
    $this->throwawayFile = sys_get_temp_dir().'/releia-candidate-'.uniqid('', true).'.sqlite';
    touch($this->throwawayFile);

    config([
        'database.connections.'.THROWAWAY_CONNECTION => [
            'driver' => 'sqlite',
            'database' => $this->throwawayFile,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => THROWAWAY_CONNECTION,
    ]);
    DB::purge(THROWAWAY_CONNECTION);
});

afterEach(function () {
    DB::disconnect(THROWAWAY_CONNECTION);
    config(['database.default' => $this->originalConnection]);
    @unlink($this->throwawayFile);
});

function migrationFile(string $name): Migration
{
    return require database_path('migrations/'.$name.'.php');
}

test('the candidate column is added to chat proposals and removed again, keeping the rows', function () {
    $createProposals = migrationFile('2026_12_14_120000_create_chat_proposals_table');
    $addCandidate = migrationFile('2026_12_14_130000_add_candidate_to_chat_proposals_table');
    $createProposals->up();
    DB::connection(THROWAWAY_CONNECTION)->table('chat_proposals')->insert([
        'chat_conversation_id' => 1,
        'kind' => 'add_to_queue',
        'status' => 'pending',
        'title' => 'Noites Brancas',
    ]);

    $addCandidate->up();

    expect(Schema::hasColumn('chat_proposals', 'candidate'))->toBeTrue()
        ->and(DB::connection(THROWAWAY_CONNECTION)->table('chat_proposals')->value('candidate'))->toBeNull();

    $addCandidate->down();

    expect(Schema::hasColumn('chat_proposals', 'candidate'))->toBeFalse()
        ->and(DB::connection(THROWAWAY_CONNECTION)->table('chat_proposals')->count())->toBe(1);
});
