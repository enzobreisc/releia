<?php

namespace App\Exceptions;

use RuntimeException;

class LaunchAgentException extends RuntimeException
{
    public static function tailscaleUnavailable(): self
    {
        return new self('Não encontrei o Tailscale neste Mac. Instale em https://tailscale.com/download e entre na sua conta, ou informe o endereço com --ip=100.x.y.z.');
    }

    public static function invalidIp(string $ip): self
    {
        return new self("\"{$ip}\" não é um endereço IPv4 válido. Use o resultado de `tailscale ip -4`, por exemplo --ip=100.101.102.103.");
    }

    public static function alreadyExists(string $path): self
    {
        return new self("{$path} já existe. Use --force para sobrescrever ou --dry-run para só ver o resultado.");
    }

    public static function loadNeedsMacOs(): self
    {
        return new self('--load só funciona no macOS, onde o launchctl existe.');
    }

    public static function dryRunCannotLoad(): self
    {
        return new self('--dry-run não grava nada, então não há o que carregar com --load.');
    }

    public static function loadFailed(string $details): self
    {
        return new self("O launchctl não conseguiu carregar o serviço: {$details}");
    }
}
