<?php

use App\Exceptions\LaunchAgentException;
use App\Services\QuickLog\LaunchAgentSettings;
use App\Services\QuickLog\LaunchAgentSetup;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->directory = sys_get_temp_dir().'/releia-mobile-setup-'.bin2hex(random_bytes(4));
    (new Filesystem)->makeDirectory($this->directory);
    $this->output = $this->directory.'/LaunchAgents/com.releia.quicklog.plist';
    Process::preventStrayProcesses();
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->directory);
});

function launchAgentSetup(string $osFamily = 'Darwin'): LaunchAgentSetup
{
    return new LaunchAgentSetup(app(ProcessFactory::class), new Filesystem, $osFamily);
}

function launchAgentSettings(): LaunchAgentSettings
{
    return new LaunchAgentSettings('100.64.0.7', '/Code/releia', '/usr/local/bin/php', '/Users/reader');
}

it('fills every placeholder of the plist template', function () {
    $template = (string) file_get_contents(base_path('docs/com.releia.quicklog.plist'));

    $plist = launchAgentSetup()->render($template, launchAgentSettings());

    expect($plist)
        ->toContain('<string>/usr/local/bin/php</string>')
        ->toContain('--host=100.64.0.7')
        ->toContain('<string>/Code/releia</string>')
        ->toContain('/Users/reader/Library/Application Support/releia/database/database.sqlite')
        ->not->toContain('TAILSCALE_IP')
        ->not->toContain('PROJECT_PATH')
        ->not->toContain('HOME_PATH')
        ->not->toContain('PHP_PATH');
});

it('escapes paths so the plist stays valid XML', function () {
    $settings = new LaunchAgentSettings('100.64.0.7', '/Code/R&D <releia>', '/usr/bin/php', '/Users/reader');

    $plist = launchAgentSetup()->render('<string>PROJECT_PATH</string>', $settings);

    expect($plist)->toBe('<string>/Code/R&amp;D &lt;releia&gt;</string>');
});

it('detects the Tailscale address from the command', function () {
    Process::fake(['tailscale ip -4' => Process::result("100.64.0.9\n")]);

    expect(launchAgentSetup()->detectTailscaleIp())->toBe('100.64.0.9');
});

it('falls back to the Tailscale app binary when the command is not on the path', function () {
    Process::fake([
        'tailscale ip -4' => Process::result('', 'command not found', 127),
        '/Applications/Tailscale.app/Contents/MacOS/Tailscale ip -4' => Process::result("100.64.0.10\n"),
    ]);

    expect(launchAgentSetup()->detectTailscaleIp())->toBe('100.64.0.10');
});

it('fails with an actionable message when Tailscale is missing', function () {
    Process::fake(fn (PendingProcess $process) => Process::result('', 'not found', 127));

    expect(fn () => launchAgentSetup()->detectTailscaleIp())
        ->toThrow(LaunchAgentException::class, '--ip=');
});

it('rejects an address that is not IPv4', function () {
    expect(fn () => launchAgentSetup()->validateIp('not-an-ip'))
        ->toThrow(LaunchAgentException::class, 'não é um endereço IPv4 válido');
});

it('writes the plist creating missing folders', function () {
    launchAgentSetup()->write($this->output, 'plist', false);

    expect(file_get_contents($this->output))->toBe('plist');
});

it('never overwrites an existing plist without force', function () {
    launchAgentSetup()->write($this->output, 'first', false);

    expect(fn () => launchAgentSetup()->write($this->output, 'second', false))
        ->toThrow(LaunchAgentException::class, '--force');
    expect(file_get_contents($this->output))->toBe('first');

    launchAgentSetup()->write($this->output, 'second', true);
    expect(file_get_contents($this->output))->toBe('second');
});

it('loads the service with launchctl on macOS', function () {
    Process::fake(['launchctl load *' => Process::result()]);

    launchAgentSetup()->load($this->output);

    Process::assertRan('launchctl load '.escapeshellarg($this->output));
});

it('refuses to load the service outside macOS', function () {
    expect(fn () => launchAgentSetup('Linux')->load($this->output))
        ->toThrow(LaunchAgentException::class, 'macOS');
});

it('prints the plist and the phone instructions on a dry run without writing', function () {
    $this->artisan('releia:mobile-setup', ['--ip' => '100.64.0.7', '--output' => $this->output, '--dry-run' => true])
        ->expectsOutputToContain('--host=100.64.0.7')
        ->expectsOutputToContain('http://100.64.0.7:8000/quick-log')
        ->expectsOutputToContain('releia-livro')
        ->assertSuccessful();

    expect(file_exists($this->output))->toBeFalse();
});

it('writes the plist to the requested output', function () {
    $this->artisan('releia:mobile-setup', ['--ip' => '100.64.0.7', '--output' => $this->output])
        ->assertSuccessful();

    expect(file_get_contents($this->output))->toContain('--host=100.64.0.7');
});

it('fails instead of overwriting an existing plist', function () {
    launchAgentSetup()->write($this->output, 'mine', false);

    $this->artisan('releia:mobile-setup', ['--ip' => '100.64.0.7', '--output' => $this->output])
        ->expectsOutputToContain('--force')
        ->assertFailed();

    expect(file_get_contents($this->output))->toBe('mine');
});

it('fails with guidance when Tailscale is missing and no address is given', function () {
    Process::fake(fn (PendingProcess $process) => Process::result('', 'not found', 127));

    $this->artisan('releia:mobile-setup', ['--output' => $this->output, '--dry-run' => true])
        ->expectsOutputToContain('--ip=')
        ->assertFailed();
});

it('refuses to combine a dry run with loading the service', function () {
    $this->artisan('releia:mobile-setup', ['--ip' => '100.64.0.7', '--dry-run' => true, '--load' => true])
        ->assertFailed();
});
