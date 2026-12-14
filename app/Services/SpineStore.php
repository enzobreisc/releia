<?php

namespace App\Services;

use App\Models\Book;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps a photo of each book's spine, as a small WebP, for the shelf to show.
 */
class SpineStore
{
    private const MAX_WIDTH = 400;

    private const QUALITY = 82;

    public function save(Book $book, UploadedFile $file): bool
    {
        $contents = $this->toWebp((string) file_get_contents($file->getRealPath()));

        if ($contents === null) {
            return false;
        }

        $this->delete($book);

        $path = "spines/{$book->id}.webp";
        Storage::disk('local')->put($path, $contents);
        Book::withoutTimestamps(fn () => $book->update(['spine_path' => $path, 'spine_version' => $book->spine_version + 1]));

        return true;
    }

    /** The version is kept, so a URL cached for an earlier photo never serves the next one. */
    public function remove(Book $book): void
    {
        $this->delete($book);

        Book::withoutTimestamps(fn () => $book->update(['spine_path' => null]));
    }

    public function delete(Book $book): void
    {
        if ($book->spine_path !== null) {
            Storage::disk('local')->delete($book->spine_path);
        }
    }

    private function toWebp(string $source): ?string
    {
        if ((imagetypes() & IMG_WEBP) === 0) {
            return null;
        }

        // GD warns on corrupt input; the false result is the answer, not an error to report.
        $image = @imagecreatefromstring($source);

        if ($image === false) {
            return null;
        }

        $image = $this->fitWidth($image);

        if ($image === null) {
            return null;
        }

        ob_start();
        $encoded = imagewebp($image, null, self::QUALITY);
        $contents = ob_get_clean();

        return $encoded && is_string($contents) ? $contents : null;
    }

    private function fitWidth(GdImage $image): ?GdImage
    {
        if (imagesx($image) <= self::MAX_WIDTH) {
            return $image;
        }

        $scaled = imagescale($image, self::MAX_WIDTH);

        return $scaled === false ? null : $scaled;
    }
}
