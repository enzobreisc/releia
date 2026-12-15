<?php

namespace App\Services\Ai\Chat;

use App\Enums\AssistantQuality;
use App\Models\Setting;

final class AssistantModelChoice
{
    public function quality(): AssistantQuality
    {
        $stored = Setting::get(AssistantQuality::SETTING);

        if (! is_string($stored)) {
            return AssistantQuality::Standard;
        }

        return AssistantQuality::tryFrom($stored) ?? AssistantQuality::Standard;
    }

    public function save(AssistantQuality $quality): void
    {
        Setting::put(AssistantQuality::SETTING, $quality->value);
    }

    public function modelName(): string
    {
        return $this->quality()->model();
    }

    public function pullCommand(): string
    {
        return 'ollama pull '.$this->modelName();
    }
}
