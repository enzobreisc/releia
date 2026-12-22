<?php

namespace App\Services\Ai\Chat\Tools;

use App\Services\Ai\Chat\ToolDefinition;
use App\Services\WebSearch\WebSearchEngine;
use App\Services\WebSearch\WebSearchUnavailable;

final class WebSearchTool implements ChatTool
{
    private const MAX_QUERY_LENGTH = 200;

    private const NO_INVENTION_NOTE = 'Não invente dados.';

    public function __construct(private readonly WebSearchEngine $engine) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'web_search',
            description: 'Pesquisa na web. Use para notícias, lançamentos, prêmios, fatos recentes e qualquer pergunta que as outras ferramentas não cobrem, '.
                'inclusive sobre assuntos fora de livros. Para livros e autores, prefira as ferramentas específicas.',
            properties: [
                'query' => ['type' => 'string', 'description' => 'Termos de busca, curtos e objetivos.'],
            ],
            required: ['query'],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $query = $arguments->text('query', self::MAX_QUERY_LENGTH);

        if ($query === null) {
            return ['error' => 'Informe o que pesquisar.'];
        }

        try {
            $results = $this->engine->search($query);
        } catch (WebSearchUnavailable) {
            return [
                'query' => $query,
                'results' => [],
                'say' => 'Não consegui pesquisar na web agora.',
                'note' => self::NO_INVENTION_NOTE,
            ];
        }

        return [
            'query' => $query,
            'results' => array_map(fn ($result): array => $result->toArray(), $results),
            'note' => 'Responda só com o que estes resultados dizem e cite a fonte pelo título.',
        ];
    }
}
