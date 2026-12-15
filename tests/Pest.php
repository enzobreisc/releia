<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

/**
 * @return array<mixed>
 */
function apiFixture(string $path): array
{
    return json_decode((string) file_get_contents(__DIR__.'/Fixtures/'.$path), true);
}

function fakeOpenLibrary(): void
{
    Http::fake(function (Request $request) {
        $url = urldecode($request->url());

        // The Brazilian edition confirms the Portuguese title by ISBN.
        if (preg_match('/bibkeys=ISBN:(\d{13})/', $url, $match) === 1) {
            $doc = openLibraryIndex()[$match[1]] ?? null;

            return Http::response($doc === null ? [] : ["ISBN:{$match[1]}" => [
                'title' => $doc['title'],
                'authors' => array_map(fn (string $name) => ['name' => $name], $doc['author_name'] ?? []),
                'cover' => ['large' => 'https://covers.openlibrary.org/b/id/1-L.jpg'],
                'number_of_pages' => 200,
                'subjects' => [['name' => 'Fiction']],
                'description' => 'x',
            ]]);
        }

        if (str_contains($url, 'brasilapi') || str_contains($url, 'googleapis')) {
            return Http::response([], 404);
        }

        return match (true) {
            str_contains($url, 'author=Itamar') => Http::response(apiFixture('open-library/search-author-itamar-vieira.json')),
            str_contains($url, 'author=Machado') => Http::response(apiFixture('open-library/search-author-machado-de-assis.json')),
            default => Http::response(['docs' => []]),
        };
    });
}

/**
 * @return array<string, array<string, mixed>>
 */
function openLibraryIndex(): array
{
    $index = [];

    foreach (['search-author-itamar-vieira', 'search-author-machado-de-assis'] as $name) {
        foreach (apiFixture("open-library/{$name}.json")['docs'] as $doc) {
            foreach ($doc['isbn'] ?? [] as $isbn) {
                $index[$isbn] ??= $doc;
            }
        }
    }

    return $index;
}

function ratedBook(string $title, string $author, int $rating, ?string $genre = null, ?string $isbn = null): Book
{
    $book = Book::factory()->withAuthors([$author])->create([
        'title' => $title,
        'genre' => $genre,
        'isbn_13' => $isbn,
    ]);

    $book->readings()->create(['status' => ReadingStatus::Read, 'rating' => $rating]);

    return $book;
}

/**
 * @param  list<array<string, mixed>>  $products
 */
function estanteVirtualPage(array $products): string
{
    $state = json_encode(['Newsletter' => [], 'SearchPage' => ['parentSkus' => $products]]);

    return "<html><script>window.__INITIAL_STATE__={$state};window.__OTHER__={\"x\":1};</script></html>";
}

/**
 * A PNG cover whose left strip (6% of the width, as the spine sees it) has one color and the rest another.
 *
 * @param  array{int, int, int}  $strip
 * @param  array{int, int, int}  $body
 */
function paintedCover(array $strip, array $body, int $width = 600, int $height = 900): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, imagecolorallocate($image, ...$body));
    imagefilledrectangle($image, 0, 0, (int) round($width * 0.06) - 1, $height - 1, imagecolorallocate($image, ...$strip));

    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

/** A cover of one background color with a centered band of another color covering about 2% of the area. */
function coverWithBand(array $background, array $band, int $width = 600, int $height = 900): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, imagecolorallocate($image, ...$background));
    imagefilledrectangle($image, (int) ($width * 0.25), (int) ($height * 0.6), (int) ($width * 0.75), (int) ($height * 0.64), imagecolorallocate($image, ...$band));

    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}
