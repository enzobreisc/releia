<?php

namespace App\Services\QuickLog;

final readonly class LaunchAgentSettings
{
    public function __construct(
        public string $tailscaleIp,
        public string $projectPath,
        public string $phpPath,
        public string $homePath,
    ) {}

    public function quickLogUrl(): string
    {
        return sprintf('http://%s:%d/quick-log', $this->tailscaleIp, LaunchAgentSetup::PORT);
    }

    public function addBookUrl(): string
    {
        return $this->quickLogUrl().'/add?isbn=';
    }
}
