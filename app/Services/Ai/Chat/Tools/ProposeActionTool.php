<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ProposalKind;
use App\Enums\ReadingStatus;
use App\Enums\RecommendationStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Models\ChatProposal;
use App\Models\Recommendation;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\BookLookup\BookCandidate;
use App\Services\ChatProposalService;
use App\Services\Recommendation\CandidateRecords;
use Closure;

final class ProposeActionTool implements ChatTool
{
    private const STATUS_UNAVAILABLE = 'unavailable';

    private const STATUS_INVALID = 'invalid';

    private const STATUS_NOT_FOUND = 'not_found';

    private const STATUS_AMBIGUOUS = 'ambiguous';

    private const STATUS_ALREADY_EXISTS = 'already_exists';

    private const STATUS_PROPOSED = 'proposed';

    private const STATUS_NOT_APPLICABLE = 'not_applicable';

    private const PROPOSED_SAY = 'Posso fazer isso. A proposta está logo abaixo, é só confirmar.';

    private const PROPOSED_NOTE = 'Não afirme que algo foi gravado.';

    private const SUGGESTION_SAY = 'Posso salvar isso na lista de sugestões. A proposta está logo abaixo, é só confirmar.';

    public function __construct(
        private readonly ChatTurnContext $context,
        private readonly ChatProposalService $proposals,
        private readonly FoundBooks $foundBooks,
        private readonly CandidateRecords $records,
    ) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'propose_action',
            description: 'Propõe uma ação para o usuário confirmar: colocar um livro na fila, adicionar um livro à lista de compras, '.
                'marcar um livro como "quero ler" ou salvar nas sugestões um livro novo achado com find_books. '.
                'Nada é gravado até o usuário confirmar. Use somente quando o usuário pedir essa ação.',
            properties: [
                'kind' => [
                    'type' => 'string',
                    'enum' => ProposalKind::values(),
                    'description' => 'add_to_queue para colocar na fila, add_to_shopping para a lista de compras, mark_want_to_read para marcar como quero ler, '.
                        'save_suggestion para salvar nas sugestões um livro novo achado com find_books.',
                ],
                'title' => ['type' => 'string', 'description' => 'Título do livro, como o usuário disse.'],
                'author' => ['type' => 'string', 'description' => 'Parte do nome do autor, para diferenciar livros com o mesmo título.'],
            ],
            required: ['kind', 'title'],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $conversation = $this->context->conversation();

        if (! $conversation instanceof ChatConversation) {
            return $this->reply(self::STATUS_UNAVAILABLE, 'Não consigo propor ações agora.');
        }

        $action = ProposedAction::fromArguments($arguments);

        if (! $action instanceof ProposedAction) {
            return $this->reply(self::STATUS_INVALID, 'Diga qual livro e qual ação.');
        }

        if ($action->kind === ProposalKind::AddToShopping) {
            return $this->propose($conversation, $action, null);
        }

        if ($action->kind === ProposalKind::SaveSuggestion) {
            return $this->saveSuggestion($conversation, $action);
        }

        $match = $this->matchFor($action);

        if ($match->kind === TitleMatchKind::None) {
            return $this->reply(self::STATUS_NOT_FOUND, 'Não achei "'.$action->title.'" na biblioteca.');
        }

        if ($match->kind === TitleMatchKind::Ambiguous) {
            return $this->ambiguous(array_map(fn (Book $book): string => $book->title, $match->records()));
        }

        $book = $match->one();

        return $this->refusalFor($action, $book) ?? $this->propose($conversation, $action, $book);
    }

    /** @return array<string, mixed> */
    private function saveSuggestion(ChatConversation $conversation, ProposedAction $action): array
    {
        $match = $this->foundBooks->match($conversation, $action);

        if ($match->kind === TitleMatchKind::Ambiguous) {
            return $this->ambiguous(array_map(fn (BookCandidate $book): string => $book->title, $match->records()));
        }

        $book = $match->one();

        if (! $book instanceof BookCandidate) {
            return $this->reply(self::STATUS_NOT_FOUND, 'Não achei "'.$action->title.'" entre os livros que encontrei. Peça uma busca antes.');
        }

        return $this->suggestionRefusalFor($conversation, $book) ?? $this->proposeSuggestion($conversation, $book);
    }

    /** @return array<string, mixed>|null */
    private function suggestionRefusalFor(ChatConversation $conversation, BookCandidate $book): ?array
    {
        if ($this->proposals->hasPendingProposal($conversation, ProposalKind::SaveSuggestion, $book->title)) {
            return $this->reply(self::STATUS_ALREADY_EXISTS, 'Já propus isso. Aguardando a confirmação.');
        }

        if ($this->records->isInLibrary($book)) {
            return $this->reply(self::STATUS_ALREADY_EXISTS, '"'.$book->title.'" já está na biblioteca.');
        }

        $recorded = $this->records->recommendationFor($book);

        if (! $recorded instanceof Recommendation) {
            return null;
        }

        return $recorded->status === RecommendationStatus::Dismissed
            ? $this->reply(self::STATUS_ALREADY_EXISTS, '"'.$book->title.'" já foi descartado antes.')
            : $this->reply(self::STATUS_ALREADY_EXISTS, '"'.$book->title.'" já está nas sugestões.');
    }

    /** @return array<string, mixed> */
    private function proposeSuggestion(ChatConversation $conversation, BookCandidate $book): array
    {
        ChatProposal::create([
            'chat_conversation_id' => $conversation->id,
            'after_entry_id' => ChatEntry::query()->where('chat_conversation_id', $conversation->id)->max('id'),
            'kind' => ProposalKind::SaveSuggestion,
            'book_id' => null,
            'title' => $book->title,
            'author' => $book->authors === [] ? null : implode(', ', $book->authors),
            'candidate' => [
                'title' => $book->title,
                'authors' => $book->authors,
                'year' => $book->publishedYear,
                'pages' => $book->pages,
                'isbn13' => $book->isbn13,
            ],
        ]);

        return $this->reply(self::STATUS_PROPOSED, self::SUGGESTION_SAY, self::PROPOSED_NOTE);
    }

    /** @return array<string, mixed>|null */
    private function refusalFor(ProposedAction $action, ?Book $book): ?array
    {
        $readingStatus = $book?->currentReading?->status;

        if (! $book instanceof Book || $action->kind->isApplicableTo($readingStatus)) {
            return null;
        }

        return $readingStatus === ReadingStatus::Reading
            ? $this->reply(self::STATUS_NOT_APPLICABLE, 'Você já está lendo "'.$book->title.'". Não há o que propor.')
            : $this->reply(self::STATUS_NOT_APPLICABLE, 'Você já leu "'.$book->title.'". Não proponho marcar como quero ler.');
    }

    /** @return array<string, mixed> */
    private function propose(ChatConversation $conversation, ProposedAction $action, ?Book $book): array
    {
        $title = $book instanceof Book ? $book->title : $action->title;

        if ($this->proposals->doneResult($action->kind, $title, $book) !== null) {
            return $this->reply(self::STATUS_ALREADY_EXISTS, $this->doneSentence($action->kind, $title));
        }

        if ($this->proposals->hasPendingProposal($conversation, $action->kind, $title)) {
            return $this->reply(self::STATUS_ALREADY_EXISTS, 'Já propus isso. Aguardando a confirmação.');
        }

        ChatProposal::create([
            'chat_conversation_id' => $conversation->id,
            'after_entry_id' => ChatEntry::query()->where('chat_conversation_id', $conversation->id)->max('id'),
            'kind' => $action->kind,
            'book_id' => $book?->id,
            'title' => $title,
            'author' => $book === null ? $action->author : $this->authorsOf($book),
        ]);

        return $this->reply(self::STATUS_PROPOSED, self::PROPOSED_SAY, self::PROPOSED_NOTE);
    }

    /** @return TitleMatch<Book> */
    private function matchFor(ProposedAction $action): TitleMatch
    {
        $books = Book::query()
            ->with('authors')
            ->whereIn('id', TextMatch::bookIdsWithTitle($action->title))
            ->orderBy('title')
            ->get();

        return TitleMatcher::match(
            $action->title,
            $books,
            fn (Book $book): string => $book->title,
            $this->authorFilter($action->author),
        );
    }

    /** @return Closure(Book): bool|null */
    private function authorFilter(?string $author): ?Closure
    {
        if ($author === null) {
            return null;
        }

        return fn (Book $book): bool => $book->authors->contains(fn (Author $bookAuthor): bool => TextMatch::authorMatches($bookAuthor->name, $author));
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, mixed>
     */
    private function ambiguous(array $titles): array
    {
        return [
            'status' => self::STATUS_AMBIGUOUS,
            'matches' => $titles,
            'say' => 'Há mais de um livro com esse nome: '.implode('; ', $titles).'. Qual deles?',
        ];
    }

    private function doneSentence(ProposalKind $kind, string $title): string
    {
        return match ($kind) {
            ProposalKind::AddToQueue => '"'.$title.'" já está na fila. Nada a propor.',
            ProposalKind::AddToShopping => '"'.$title.'" já está na lista de compras. Nada a propor.',
            ProposalKind::MarkWantToRead => '"'.$title.'" já está como quero ler. Nada a propor.',
            ProposalKind::SaveSuggestion => '"'.$title.'" já está nas sugestões. Nada a propor.',
        };
    }

    private function authorsOf(Book $book): ?string
    {
        return $book->authors->pluck('name')->implode(', ') ?: null;
    }

    /** @return array<string, string> */
    private function reply(string $status, string $say, ?string $note = null): array
    {
        return array_filter(['status' => $status, 'say' => $say, 'note' => $note]);
    }
}
