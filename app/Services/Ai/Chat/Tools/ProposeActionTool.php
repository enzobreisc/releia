<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ProposalKind;
use App\Enums\ReadingStatus;
use App\Enums\RecommendationStatus;
use App\Http\Requests\InputLimits;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Models\ChatProposal;
use App\Models\Reading;
use App\Models\Recommendation;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\BookLookup\BookCandidate;
use App\Services\ChatProposalService;
use App\Services\Recommendation\CandidateRecords;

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
        private readonly LibraryBookMatcher $matcher,
    ) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'propose_action',
            description: 'Propõe uma ação para o usuário confirmar: colocar um livro na fila, adicionar um livro à lista de compras, '.
                'marcar um livro como "quero ler", salvar nas sugestões um livro novo achado com find_books, '.
                'avaliar um livro lido ou abandonado, mudar o status de leitura de um livro, '.
                'anotar um trecho, reflexão ou citação de um livro ou definir a meta de leitura. '.
                'Nada é gravado até o usuário confirmar. Use somente quando o usuário pedir essa ação.',
            properties: [
                'kind' => [
                    'type' => 'string',
                    'enum' => ProposalKind::values(),
                    'description' => 'add_to_queue para colocar na fila, add_to_shopping para a lista de compras, mark_want_to_read para marcar como quero ler, '.
                        'save_suggestion para salvar nas sugestões um livro novo achado com find_books, '.
                        'rate_book para avaliar o livro, change_status para mudar o status de leitura, '.
                        'add_note para anotar sobre o livro, set_goal para definir a meta de leitura.',
                ],
                'title' => ['type' => 'string', 'description' => 'Título do livro, como o usuário disse. Só para ações sobre um livro, não para set_goal.'],
                'author' => ['type' => 'string', 'description' => 'Parte do nome do autor, para diferenciar livros com o mesmo título.'],
                'rating' => [
                    'type' => 'integer',
                    'minimum' => Reading::MIN_RATING,
                    'maximum' => Reading::MAX_RATING,
                    'description' => 'Só use se o usuário pediu para avaliar o livro. Nota de 1 a 5.',
                ],
                'status' => [
                    'type' => 'string',
                    'enum' => ProposalPayload::changeableStatusValues(),
                    'description' => 'Só use se o usuário pediu para mudar o status de leitura. reading para lendo, read para lido, abandoned para abandonado.',
                ],
                'note' => ['type' => 'string', 'description' => 'Só use se o usuário pediu para anotar sobre o livro. Texto da nota, como o usuário disse.'],
                'note_kind' => [
                    'type' => 'string',
                    'enum' => ProposalPayload::noteKindValues(),
                    'description' => 'Só use se o usuário disse o tipo da nota. excerpt para trecho, reflection para reflexão, quote para citação.',
                ],
                'page' => [
                    'type' => 'integer',
                    'minimum' => InputLimits::NOTE_PAGE_MIN,
                    'maximum' => InputLimits::NOTE_PAGE_MAX,
                    'description' => 'Só use se o usuário citou a página da nota.',
                ],
                'yearly_goal' => [
                    'type' => 'integer',
                    'minimum' => InputLimits::YEARLY_GOAL_MIN,
                    'maximum' => InputLimits::YEARLY_GOAL_MAX,
                    'description' => 'Só use se o usuário pediu a meta de livros por ano. Número de livros no ano.',
                ],
                'daily_goal' => [
                    'type' => 'integer',
                    'minimum' => InputLimits::DAILY_GOAL_MIN,
                    'maximum' => InputLimits::DAILY_GOAL_MAX,
                    'description' => 'Só use se o usuário pediu a meta de páginas por dia. Número de páginas por dia.',
                ],
            ],
            required: ['kind'],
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

        $payload = ProposalPayload::fromArguments($action->kind, $arguments);

        if ($payload === null) {
            return $this->reply(self::STATUS_INVALID, ProposalPayload::invalidSentence($action->kind));
        }

        $action = $action->withPayload($payload);

        if (in_array($action->kind, [ProposalKind::AddToShopping, ProposalKind::SetGoal], true)) {
            return $this->propose($conversation, $action, null);
        }

        if ($action->kind === ProposalKind::SaveSuggestion) {
            return $this->saveSuggestion($conversation, $action);
        }

        $match = $this->matcher->match($action->title, $action->author);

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

        return $this->reply(self::STATUS_NOT_APPLICABLE, $this->refusalSentence($action->kind, $book, $readingStatus));
    }

    private function refusalSentence(ProposalKind $kind, Book $book, ?ReadingStatus $readingStatus): string
    {
        return match ($kind) {
            ProposalKind::MarkWantToRead => $readingStatus === ReadingStatus::Reading
                ? 'Você já está lendo "'.$book->title.'". Não há o que propor.'
                : 'Você já leu "'.$book->title.'". Não proponho marcar como quero ler.',
            ProposalKind::RateBook => 'Só dá para avaliar um livro lido ou abandonado.',
            ProposalKind::ChangeStatus => 'Você já leu "'.$book->title.'". Não mudo o status de um livro lido.',
            ProposalKind::AddToQueue,
            ProposalKind::AddToShopping,
            ProposalKind::SaveSuggestion,
            ProposalKind::AddNote,
            ProposalKind::SetGoal => 'Não há o que propor.',
        };
    }

    /** @return array<string, mixed> */
    private function propose(ChatConversation $conversation, ProposedAction $action, ?Book $book): array
    {
        $title = $book instanceof Book ? $book->title : $action->title;

        if ($this->proposals->doneResult($action->kind, $title, $book, $action->payload) !== null) {
            return $this->reply(self::STATUS_ALREADY_EXISTS, $this->doneSentence($action->kind, $title));
        }

        $pending = $this->proposals->pendingProposal($conversation, $action->kind, $title);

        if ($pending instanceof ChatProposal) {
            if (($pending->payload ?? []) === $action->payload) {
                return $this->reply(self::STATUS_ALREADY_EXISTS, 'Já propus isso. Aguardando a confirmação.');
            }

            $this->proposals->discard($pending);
        }

        ChatProposal::create([
            'chat_conversation_id' => $conversation->id,
            'after_entry_id' => ChatEntry::query()->where('chat_conversation_id', $conversation->id)->max('id'),
            'kind' => $action->kind,
            'book_id' => $book?->id,
            'title' => $title,
            'author' => $book === null ? $action->author : $this->authorsOf($book),
            'payload' => $action->payload === [] ? null : $action->payload,
        ]);

        return $this->reply(self::STATUS_PROPOSED, self::PROPOSED_SAY, self::PROPOSED_NOTE);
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
            ProposalKind::RateBook => '"'.$title.'" já tem essa nota. Nada a propor.',
            ProposalKind::ChangeStatus => '"'.$title.'" já está com esse status. Nada a propor.',
            ProposalKind::AddNote => '"'.$title.'" já tem essa nota. Nada a propor.',
            ProposalKind::SetGoal => 'Essa meta já está definida. Nada a propor.',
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
