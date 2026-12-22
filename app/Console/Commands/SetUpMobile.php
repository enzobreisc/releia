<?php

namespace App\Console\Commands;

use App\Exceptions\LaunchAgentException;
use App\Services\QuickLog\LaunchAgentSettings;
use App\Services\QuickLog\LaunchAgentSetup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

#[Signature('releia:mobile-setup
    {--ip= : Endereço do Tailscale (padrão: saída de `tailscale ip -4`)}
    {--output= : Onde gravar o plist (padrão: ~/Library/LaunchAgents)}
    {--dry-run : Mostra o plist em vez de gravar}
    {--force : Sobrescreve um plist existente}
    {--load : Carrega o serviço com launchctl (só no macOS)}')]
#[Description('Gera o serviço launchd que serve o registro rápido de leitura para o celular')]
class SetUpMobile extends Command
{
    private const TEMPLATE = 'docs/com.releia.quicklog.plist';

    public function handle(LaunchAgentSetup $setup, Filesystem $files): int
    {
        try {
            $this->assertOptionsCombine();

            $home = $this->homePath();
            $settings = new LaunchAgentSettings(
                tailscaleIp: $this->tailscaleIp($setup),
                projectPath: base_path(),
                phpPath: PHP_BINARY,
                homePath: $home,
            );
            $plist = $setup->render($files->get(base_path(self::TEMPLATE)), $settings);

            if ($this->option('dry-run')) {
                $this->line($plist);
            } else {
                $this->install($setup, $plist, $this->outputPath($setup, $home));
            }

            $this->printPhoneInstructions($settings);
        } catch (LaunchAgentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function assertOptionsCombine(): void
    {
        if ($this->option('dry-run') && $this->option('load')) {
            throw LaunchAgentException::dryRunCannotLoad();
        }
    }

    private function tailscaleIp(LaunchAgentSetup $setup): string
    {
        $ip = $this->option('ip');

        return is_string($ip) && $ip !== '' ? $setup->validateIp($ip) : $setup->detectTailscaleIp();
    }

    private function homePath(): string
    {
        return rtrim((string) getenv('HOME'), '/');
    }

    private function outputPath(LaunchAgentSetup $setup, string $home): string
    {
        $output = $this->option('output');

        return is_string($output) && $output !== '' ? $output : $setup->defaultOutputPath($home);
    }

    private function install(LaunchAgentSetup $setup, string $plist, string $path): void
    {
        $setup->write($path, $plist, (bool) $this->option('force'));
        $this->info("Serviço gravado em {$path}");

        if ($this->option('load')) {
            $setup->load($path);
            $this->info('Serviço carregado com launchctl.');
        } else {
            $this->line("Para iniciar: launchctl load {$path}");
        }
    }

    private function printPhoneInstructions(LaunchAgentSettings $settings): void
    {
        $this->newLine();
        $this->line('No celular, abra e escolha "Adicionar à Tela de Início":');
        $this->line('  '.$settings->quickLogUrl());
        $this->newLine();
        $this->line('Atalho do botão "+ Livro" (app Atalhos): crie um atalho chamado exatamente');
        $this->line('  '.LaunchAgentSetup::SHORTCUT_NAME);
        $this->line('com "Digitalizar código QR ou de barras" e "Abrir URLs" com');
        $this->line('  '.$settings->addBookUrl().'<código lido>');
    }
}
