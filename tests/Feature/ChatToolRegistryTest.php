<?php

use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\Ai\Chat\Tools\ChatTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use Illuminate\Support\Facades\Exceptions;

function failingChatTool(): ChatTool
{
    return new class implements ChatTool
    {
        public function definition(): ToolDefinition
        {
            return new ToolDefinition('quebra', 'Sempre falha');
        }

        public function run(ToolArguments $arguments): array
        {
            throw new RuntimeException('falha interna');
        }
    };
}

function accentedChatTool(): ChatTool
{
    return new class implements ChatTool
    {
        public function definition(): ToolDefinition
        {
            return new ToolDefinition('acentos', 'Devolve texto com acentos');
        }

        public function run(ToolArguments $arguments): array
        {
            return ['titulo' => 'Ação e reflexão'];
        }
    };
}

test('the registry lists the sixteen tools, each under a unique name', function () {
    $names = array_map(fn (ToolDefinition $definition) => $definition->name, app(ToolRegistry::class)->definitions());

    expect($names)->toHaveCount(16)
        ->and(array_unique($names))->toHaveCount(16)
        ->and($names)->toEqualCanonicalizing([
            'search_library',
            'get_queue',
            'get_shopping_list',
            'reading_stats',
            'search_notes',
            'find_books',
            'taste_profile',
            'recommend_books',
            'lookup_price',
            'lookup_author',
            'propose_action',
            'compare_books',
            'reading_timeline',
            'library_gaps',
            'related_to',
            'web_search',
        ]);
});

test('every search tool tells the model to use filters only when the user asks', function () {
    $toolsWithoutFilters = ['propose_action', 'taste_profile', 'recommend_books', 'compare_books', 'library_gaps', 'related_to', 'web_search'];
    $definitions = array_filter(app(ToolRegistry::class)->definitions(), fn (ToolDefinition $definition): bool => ! in_array($definition->name, $toolsWithoutFilters, true));
    $descriptions = array_map(fn (ToolDefinition $definition) => $definition->description, $definitions);

    expect($descriptions)->each->toContain('Use filtros somente quando o usuário pedir.');
});

test('the registry resolves taste_profile and recommend_books from the container', function () {
    $registry = app(ToolRegistry::class);

    expect($registry->execute(new ToolCall('taste_profile')))->not->toContain('Ferramenta desconhecida')
        ->and($registry->execute(new ToolCall('recommend_books')))->not->toContain('Ferramenta desconhecida');
});

test('an unknown tool returns an error that names it', function () {
    $result = app(ToolRegistry::class)->execute(new ToolCall('apagar_tudo'));

    expect(json_decode($result, true))->toBe(['error' => 'Ferramenta desconhecida: apagar_tudo']);
});

test('a tool that throws returns the generic error and reports the exception', function () {
    Exceptions::fake();

    $result = (new ToolRegistry([failingChatTool()]))->execute(new ToolCall('quebra'));

    expect(json_decode($result, true))->toBe(['error' => 'Não foi possível consultar isso. Nada foi alterado.'])
        ->and($result)->not->toContain('falha interna');
    Exceptions::assertReported(RuntimeException::class);
});

test('a tool result is valid JSON with accents left unescaped', function () {
    $result = (new ToolRegistry([accentedChatTool()]))->execute(new ToolCall('acentos'));

    expect($result)->toContain('Ação e reflexão')
        ->and(json_decode($result, true, flags: JSON_THROW_ON_ERROR))->toBe(['titulo' => 'Ação e reflexão']);
});
