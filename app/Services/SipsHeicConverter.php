<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Chromium cannot decode HEIC, so the photo is converted by macOS sips before the browser crops it.
 */
class SipsHeicConverter implements HeicConverter
{
    private const SIPS_BINARY = '/usr/bin/sips';

    private const TIMEOUT_SECONDS = 30;

    private const JPEG_QUALITY = 85;

    private const MAX_DIMENSION = 2000;

    public function toJpeg(UploadedFile $photo): string
    {
        $input = $this->temporaryPath('heic');
        $output = $this->temporaryPath('jpg');

        try {
            if (! copy($photo->getRealPath(), $input)) {
                throw new UnreadablePhoto;
            }

            $this->runSips($input, $output);

            $jpeg = is_file($output) ? (string) file_get_contents($output) : '';

            if ($jpeg === '') {
                throw new UnreadablePhoto;
            }

            return $jpeg;
        } finally {
            File::delete([$input, $output]);
        }
    }

    private function runSips(string $input, string $output): void
    {
        $process = new Process([
            self::SIPS_BINARY, '-s', 'format', 'jpeg',
            '-s', 'formatOptions', (string) self::JPEG_QUALITY,
            '-Z', (string) self::MAX_DIMENSION,
            $input, '--out', $output,
        ]);
        $process->setTimeout(self::TIMEOUT_SECONDS);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new UnreadablePhoto;
        }

        if (! $process->isSuccessful()) {
            throw new UnreadablePhoto;
        }
    }

    private function temporaryPath(string $extension): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.Str::uuid()->toString().'.'.$extension;
    }
}
