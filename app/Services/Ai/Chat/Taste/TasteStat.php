<?php

namespace App\Services\Ai\Chat\Taste;

/** How the reader's finished and abandoned books spread over one author or one genre. */
final readonly class TasteStat
{
    private function __construct(
        public string $name,
        public int $booksRead,
        public int $abandoned,
        private int $ratingTotal,
        private int $ratedBooks,
    ) {}

    public static function named(string $name): self
    {
        return new self($name, 0, 0, 0, 0);
    }

    public function withFinishedBook(?int $rating): self
    {
        return new self(
            $this->name,
            $this->booksRead + 1,
            $this->abandoned,
            $this->ratingTotal + ($rating ?? 0),
            $rating === null ? $this->ratedBooks : $this->ratedBooks + 1,
        );
    }

    public function withAbandonedBook(): self
    {
        return new self($this->name, $this->booksRead, $this->abandoned + 1, $this->ratingTotal, $this->ratedBooks);
    }

    public function averageRating(): ?float
    {
        return $this->ratedBooks === 0 ? null : $this->ratingTotal / $this->ratedBooks;
    }
}
