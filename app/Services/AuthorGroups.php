<?php

namespace App\Services;

use App\Models\Author;
use App\Support\BookIdentity;
use Illuminate\Database\Eloquent\Collection;

/**
 * Authors in the library that are the same person, under different spellings: they
 * share an Open Library key, or their names differ only in accents, case or
 * punctuation ("Júnior" and "Junior"). The authors list and the author page group
 * them the same way, so a card and its page show the same books.
 */
class AuthorGroups
{
    /**
     * Groups in the order their first author appears.
     *
     * @param  Collection<int, Author>  $authors
     * @return list<Collection<int, Author>>
     */
    public function of(Collection $authors): array
    {
        $parents = $authors->mapWithKeys(fn (Author $author) => [$author->id => $author->id])->all();
        $firstWithToken = [];

        foreach ($authors as $author) {
            foreach ($this->identityTokens($author) as $token) {
                if (isset($firstWithToken[$token])) {
                    $this->union($parents, $firstWithToken[$token], $author->id);
                } else {
                    $firstWithToken[$token] = $author->id;
                }
            }
        }

        return array_values($authors
            ->groupBy(fn (Author $author) => $this->root($parents, $author->id))
            ->map(fn ($group) => new Collection($group->all()))
            ->all());
    }

    /**
     * The author's group among every author in the library, the author included.
     *
     * @return Collection<int, Author>
     */
    public function containing(Author $author): Collection
    {
        foreach ($this->of(Author::query()->orderBy('id')->get()) as $group) {
            if ($group->contains('id', $author->id)) {
                return $group;
            }
        }

        return new Collection([$author]);
    }

    /** @return list<string> */
    private function identityTokens(Author $author): array
    {
        $keys = $author->open_library_key === null || $author->open_library_key === ''
            ? []
            : explode(',', $author->open_library_key);

        return [
            'name:'.BookIdentity::normalize($author->name),
            ...array_map(fn (string $key) => "key:{$key}", $keys),
        ];
    }

    /** @param  array<int, int>  $parents */
    private function union(array &$parents, int $first, int $second): void
    {
        $parents[$this->root($parents, $second)] = $this->root($parents, $first);
    }

    /** @param  array<int, int>  $parents */
    private function root(array &$parents, int $id): int
    {
        while ($parents[$id] !== $id) {
            $parents[$id] = $parents[$parents[$id]];
            $id = $parents[$id];
        }

        return $id;
    }
}
