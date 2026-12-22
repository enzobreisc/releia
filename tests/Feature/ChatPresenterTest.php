<?php

use App\Http\Presenters\ChatPresenter;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\Ai\Chat\Tools\ToolRegistry;

test('every registered tool has its own label while it runs and once it has run', function () {
    $genericLabel = ChatPresenter::toolLabel('ferramenta_inexistente');
    $genericRunningLabel = ChatPresenter::runningLabel('ferramenta_inexistente');

    $definitions = array_map(fn (ToolDefinition $definition): string => $definition->name, app(ToolRegistry::class)->definitions());

    expect($definitions)->not->toBeEmpty();

    foreach ($definitions as $name) {
        expect(ChatPresenter::toolLabel($name))->not->toBe($genericLabel)
            ->and(ChatPresenter::runningLabel($name))->not->toBe($genericRunningLabel);
    }
});

test('the newer tools show their own labels', function (string $tool, string $done, string $running) {
    expect(ChatPresenter::toolLabel($tool))->toBe($done)
        ->and(ChatPresenter::runningLabel($tool))->toBe($running);
})->with([
    'find_books' => ['find_books', 'Buscou livros novos', 'Buscando livros novos'],
    'lookup_price' => ['lookup_price', 'Consultou o preço', 'Consultando o preço'],
    'lookup_author' => ['lookup_author', 'Consultou o autor', 'Consultando o autor'],
    'propose_action' => ['propose_action', 'Preparou uma proposta', 'Preparando uma proposta'],
    'compare_books' => ['compare_books', 'Comparou livros', 'Comparando livros'],
    'reading_timeline' => ['reading_timeline', 'Consultou a linha do tempo', 'Consultando a linha do tempo'],
    'library_gaps' => ['library_gaps', 'Procurou lacunas na biblioteca', 'Procurando lacunas na biblioteca'],
    'related_to' => ['related_to', 'Buscou livros parecidos', 'Buscando livros parecidos'],
    'web_search' => ['web_search', 'Pesquisou na web', 'Pesquisando na web'],
]);
