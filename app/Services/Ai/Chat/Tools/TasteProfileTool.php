<?php

namespace App\Services\Ai\Chat\Tools;

use App\Services\Ai\Chat\Taste\TasteProfileBuilder;
use App\Services\Ai\Chat\ToolDefinition;

final class TasteProfileTool implements ChatTool
{
    private const NO_FINISHED_READINGS_SAY = 'Ainda não há leituras terminadas para conhecer seu gosto.';

    private const RATING_NOTE = 'Notas: 5 amou, 4 muito bom, 3 bom, 2 fraco, 1 não gostou. Use só estes dados; não faça contas.';

    public function __construct(private readonly TasteProfileBuilder $profiles = new TasteProfileBuilder) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'taste_profile',
            description: 'Gosto de leitura do usuário: gêneros e autores que mais lê, autores bem avaliados, o que costuma abandonar e ritmo de leitura. '.
                'Não recebe filtros. Use para conhecer o gosto do usuário ou recomendar livros.',
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $profile = $this->profiles->build();

        if ($profile->history->booksRead === 0) {
            return ['books_read' => 0, 'say' => self::NO_FINISHED_READINGS_SAY];
        }

        return [...$profile->toArray(), 'note' => self::RATING_NOTE];
    }
}
