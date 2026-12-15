<?php

namespace App\Services\Ai\Chat\Tools;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A period of `date` values. Dates may be stored with a time, so the end is exclusive. */
final readonly class ReadingWindow
{
    private function __construct(
        private string $from,
        private string $until,
    ) {}

    public static function year(int $year): self
    {
        return new self(
            CarbonImmutable::create($year, 1, 1)->toDateString(),
            CarbonImmutable::create($year + 1, 1, 1)->toDateString(),
        );
    }

    public static function month(int $year, int $month): self
    {
        $start = CarbonImmutable::create($year, $month, 1);

        return new self($start->toDateString(), $start->addMonth()->toDateString());
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query, string $column): Builder
    {
        return $query
            ->where($column, '>=', $this->from)
            ->where($column, '<', $this->until);
    }
}
