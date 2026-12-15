<?php

namespace App\Services\Ai\Chat;

use Closure;
use php_user_filter;
use RuntimeException;

/**
 * Reports the text written so far while the response body is still being received. A write filter
 * on a plain stream keeps the cURL handler, so timeouts and refused connections look as before.
 */
final class StreamedTextFilter extends php_user_filter
{
    private const NAME = 'releia.streamed_text';

    private string $pendingLine = '';

    private string $text = '';

    /**
     * @param  Closure(string): void  $onText
     * @return resource
     */
    public static function sink(Closure $onText)
    {
        if (! in_array(self::NAME, stream_get_filters(), true)) {
            stream_filter_register(self::NAME, self::class);
        }

        $sink = fopen('php://temp', 'w+') ?: throw new RuntimeException('Could not open a temporary stream.');
        stream_filter_append($sink, self::NAME, STREAM_FILTER_WRITE, $onText);

        return $sink;
    }

    public function filter($in, $out, &$consumed, bool $closing): int
    {
        while ($bucket = stream_bucket_make_writeable($in)) {
            $consumed += $bucket->datalen;
            $this->read($bucket->data);
            stream_bucket_append($out, $bucket);
        }

        return PSFS_PASS_ON;
    }

    private function read(string $data): void
    {
        $lines = explode("\n", $this->pendingLine.$data);
        $this->pendingLine = array_pop($lines);

        foreach ($lines as $line) {
            $this->report($line);
        }
    }

    private function report(string $line): void
    {
        $chunk = json_decode($line, true);
        $piece = is_array($chunk) ? OllamaStreamedReply::textOf($chunk) : '';

        if ($piece === '') {
            return;
        }

        $this->text .= $piece;
        ($this->params)($this->text);
    }
}
