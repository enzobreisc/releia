<?php

namespace App\Services\QuickLog;

use App\Exceptions\LaunchAgentException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Process\Factory as ProcessFactory;

class LaunchAgentSetup
{
    public const PORT = 8000;

    public const SHORTCUT_NAME = 'releia-livro';

    private const TAILSCALE_COMMANDS = [
        'tailscale ip -4',
        '/Applications/Tailscale.app/Contents/MacOS/Tailscale ip -4',
    ];

    public function __construct(
        private readonly ProcessFactory $process,
        private readonly Filesystem $files,
        private readonly string $osFamily = PHP_OS_FAMILY,
    ) {}

    public function isMacOs(): bool
    {
        return $this->osFamily === 'Darwin';
    }

    public function defaultOutputPath(string $homePath): string
    {
        return $homePath.'/Library/LaunchAgents/com.releia.quicklog.plist';
    }

    /**
     * @throws LaunchAgentException
     */
    public function detectTailscaleIp(): string
    {
        foreach (self::TAILSCALE_COMMANDS as $command) {
            $ip = $this->tailscaleIpFrom($command);

            if ($ip !== null) {
                return $ip;
            }
        }

        throw LaunchAgentException::tailscaleUnavailable();
    }

    /**
     * @throws LaunchAgentException
     */
    public function validateIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw LaunchAgentException::invalidIp($ip);
        }

        return $ip;
    }

    public function render(string $template, LaunchAgentSettings $settings): string
    {
        return strtr($template, array_map($this->escapeForXml(...), [
            'TAILSCALE_IP' => $settings->tailscaleIp,
            'PROJECT_PATH' => $settings->projectPath,
            'PHP_PATH' => $settings->phpPath,
            'HOME_PATH' => $settings->homePath,
        ]));
    }

    /**
     * @throws LaunchAgentException
     */
    public function write(string $path, string $contents, bool $overwrite): void
    {
        if ($this->files->exists($path) && ! $overwrite) {
            throw LaunchAgentException::alreadyExists($path);
        }

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $contents);
    }

    /**
     * @throws LaunchAgentException
     */
    public function load(string $path): void
    {
        if (! $this->isMacOs()) {
            throw LaunchAgentException::loadNeedsMacOs();
        }

        $result = $this->process->newPendingProcess()->run('launchctl load '.escapeshellarg($path));

        if ($result->failed()) {
            throw LaunchAgentException::loadFailed(trim($result->errorOutput()));
        }
    }

    private function tailscaleIpFrom(string $command): ?string
    {
        $result = $this->process->newPendingProcess()->run($command);

        if ($result->failed()) {
            return null;
        }

        $firstLine = trim(strtok($result->output(), "\n") ?: '');

        return filter_var($firstLine, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false ? null : $firstLine;
    }

    private function escapeForXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
