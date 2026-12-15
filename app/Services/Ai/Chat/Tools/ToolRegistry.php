<?php

namespace App\Services\Ai\Chat\Tools;

use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\ToolDefinition;
use Throwable;

final class ToolRegistry
{
    private const FAILURE_MESSAGE = 'Não foi possível consultar isso. Nada foi alterado.';

    /** @var array<string, ChatTool> */
    private array $tools = [];

    /** @param list<ChatTool> $tools */
    public function __construct(array $tools)
    {
        foreach ($tools as $tool) {
            $this->tools[$tool->definition()->name] = $tool;
        }
    }

    /** @return list<ToolDefinition> */
    public function definitions(): array
    {
        return array_values(array_map(
            fn (ChatTool $tool): ToolDefinition => $tool->definition(),
            $this->tools,
        ));
    }

    public function execute(ToolCall $call): string
    {
        $tool = $this->tools[$call->name] ?? null;

        if ($tool === null) {
            return $this->encode(['error' => 'Ferramenta desconhecida: '.$call->name]);
        }

        try {
            return $this->encode($tool->run(new ToolArguments($call->arguments)));
        } catch (Throwable $exception) {
            report($exception);

            return $this->encode(['error' => self::FAILURE_MESSAGE]);
        }
    }

    /** @param array<string, mixed> $result */
    private function encode(array $result): string
    {
        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
