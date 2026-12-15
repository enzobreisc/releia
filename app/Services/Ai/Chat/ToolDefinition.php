<?php

namespace App\Services\Ai\Chat;

final readonly class ToolDefinition
{
    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @param  list<string>  $required
     */
    public function __construct(
        public string $name,
        public string $description,
        public array $properties = [],
        public array $required = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $this->name,
                'description' => $this->description,
                'parameters' => [
                    'type' => 'object',
                    'properties' => (object) $this->properties,
                    'required' => $this->required,
                ],
            ],
        ];
    }
}
