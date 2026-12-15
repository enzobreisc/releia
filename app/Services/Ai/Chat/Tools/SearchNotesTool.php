<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\NoteKind;
use App\Models\Note;
use App\Services\Ai\Chat\ToolDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

final class SearchNotesTool implements ChatTool
{
    private const DEFAULT_LIMIT = 10;

    private const MAX_LIMIT = 20;

    private const TEXT_LIMIT = 280;

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'search_notes',
            description: 'Pesquisa as anotações do usuário (trechos, reflexões e citações), da mais recente para a mais antiga. '.
                'Todos os filtros são opcionais. Use filtros somente quando o usuário pedir.',
            properties: [
                'query' => ['type' => 'string', 'description' => 'Só use se o usuário pediu anotações com determinado texto. Uma palavra ou frase que aparece dentro do texto da anotação, nunca o título de um livro. Acentos e maiúsculas não importam.'],
                'book' => ['type' => 'string', 'description' => 'Só use se o usuário citou um livro. Título do livro a que as anotações pertencem; parte do título basta.'],
                'tag' => ['type' => 'string', 'description' => 'Só use se o usuário pediu uma tag. Tag, sem o #.'],
                'kind' => ['type' => 'string', 'enum' => array_column(NoteKind::options(), 'value'), 'description' => 'Só use se o usuário pediu explicitamente trechos, reflexões ou citações. Tipo da anotação.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT, 'description' => 'Só use se o usuário pediu uma quantidade de anotações. Padrão 10, máximo 20.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $notes = $this->matchingNotes($arguments);
        $limit = min(self::MAX_LIMIT, $arguments->integer('limit', 1, PHP_INT_MAX) ?? self::DEFAULT_LIMIT);

        return [
            'total' => $notes->count(),
            'notes' => $notes->take($limit)->map(fn (Note $note): array => $this->summary($note))->values()->all(),
        ];
    }

    /**
     * A query that matches no note text but names a library book returns that book's notes,
     * since models often pass the book title as the query.
     *
     * @return Collection<int, Note>
     */
    private function matchingNotes(ToolArguments $arguments): Collection
    {
        $book = $arguments->text('book');
        $bookIds = $book === null ? null : TextMatch::bookIdsWithTitle($book);
        $notes = $this->candidateNotes($arguments, $bookIds)->get();
        $query = $arguments->text('query');

        if ($query === null) {
            return $notes;
        }

        $textMatches = $notes
            ->filter(fn (Note $note): bool => TextMatch::contains($note->body_md, $query))
            ->values();

        if ($textMatches->isNotEmpty() || $book !== null) {
            return $textMatches;
        }

        return $this->candidateNotes($arguments, TextMatch::bookIdsWithTitle($query))->get();
    }

    /**
     * The query text is matched in PHP, because notes have no normalized search column.
     *
     * @param  list<int>|null  $bookIds  Restricts the notes to these books when given.
     * @return Builder<Note>
     */
    private function candidateNotes(ToolArguments $arguments, ?array $bookIds): Builder
    {
        $notes = Note::query()
            ->with(['book', 'tags'])
            ->latest('created_at')
            ->latest('id');

        $kind = $arguments->oneOf('kind', array_column(NoteKind::options(), 'value'));
        if ($kind !== null) {
            $notes->where('kind', $kind);
        }

        if ($bookIds !== null) {
            $notes->whereIn('book_id', $bookIds);
        }

        $tag = $arguments->text('tag');
        if ($tag !== null) {
            $notes->whereHas('tags', fn (Builder $tags) => $tags->where('name', $this->normalizedTag($tag)));
        }

        return $notes;
    }

    /** Tags are stored as ASCII lowercase, without the "#". */
    private function normalizedTag(string $tag): string
    {
        return Str::of($tag)->trim('#')->ascii()->lower()->toString();
    }

    /** @return array<string, mixed> */
    private function summary(Note $note): array
    {
        return [
            'book' => $note->book->title,
            'page' => $note->page,
            'kind' => $note->kind->value,
            'text' => Str::limit($note->body_md, self::TEXT_LIMIT, '…'),
            'tags' => $note->tags->pluck('name')->values()->all(),
        ];
    }
}
