<?php

namespace App\Enums;

/** Which local model answers the Assistant: the fast default or the larger one with better answers. */
enum AssistantQuality: string
{
    case Standard = 'standard';
    case High = 'high';

    public const SETTING = 'assistant.quality';

    public function model(): string
    {
        return match ($this) {
            self::Standard => config()->string('services.ollama.chat_model'),
            self::High => config()->string('services.ollama.high_quality_model'),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Standard => __('Padrão'),
            self::High => __('Alta'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Standard => __('Rápido e leve.'),
            self::High => __('Respostas melhores, usa mais memória e é mais lento.'),
        };
    }

    /**
     * @return list<array{value: string, label: string, description: string, model: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $quality): array => [
                'value' => $quality->value,
                'label' => $quality->label(),
                'description' => $quality->description(),
                'model' => $quality->model(),
            ],
            self::cases(),
        );
    }
}
