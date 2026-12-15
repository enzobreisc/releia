<?php

namespace App\Services\Ai\Chat\Evaluation;

use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PDO;

/** A throwaway database, holding the demo library or a copy of a given one, so an evaluation never writes a real library. */
final class EvaluationDatabase
{
    private const CONNECTION = 'assistant_evaluation';

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function using(callable $callback, ?string $sourcePath = null): mixed
    {
        $path = tempnam(sys_get_temp_dir(), 'releia-evaluation-');
        $previous = config()->string('database.default');

        config([
            'database.connections.'.self::CONNECTION => [...config()->array('database.connections.sqlite'), 'database' => $path],
            'database.default' => self::CONNECTION,
        ]);

        try {
            $this->fill($path, $sourcePath);

            return $callback();
        } finally {
            config(['database.default' => $previous]);
            DB::purge(self::CONNECTION);
            unlink($path);
        }
    }

    private function fill(string $path, ?string $sourcePath): void
    {
        if ($sourcePath !== null) {
            // VACUUM INTO also copies what is still in the write-ahead log, unlike copying the file.
            $source = new PDO('sqlite:'.$sourcePath);
            $source->exec('VACUUM INTO '.$source->quote($path));
        }

        Artisan::call('migrate', ['--force' => true]);

        if ($sourcePath === null) {
            Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        }
    }
}
