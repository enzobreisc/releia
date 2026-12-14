<?php

use App\Http\Presenters\BookPresenter;
use App\Models\Book;
use App\Services\SpineStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function spineFile(string $name = 'spine.jpg', int $width = 600, int $height = 900): UploadedFile
{
    return UploadedFile::fake()->image($name, $width, $height);
}

test('uploading a spine stores a webp no wider than 400px', function () {
    $book = Book::factory()->create();

    $this->post(route('spines.store', $book), ['image' => spineFile()])->assertRedirect();

    Storage::disk('local')->assertExists("spines/{$book->id}.webp");
    $stored = getimagesizefromstring(Storage::disk('local')->get("spines/{$book->id}.webp"));

    expect($stored[0])->toBe(400)
        ->and($stored[1])->toBe(600)
        ->and($stored['mime'])->toBe('image/webp');
    expect($book->refresh())
        ->spine_path->toBe("spines/{$book->id}.webp")
        ->spine_version->toBe(1);
});

test('uploading a spine rejects a file that is not an image', function () {
    $book = Book::factory()->create();

    $this->post(route('spines.store', $book), ['image' => UploadedFile::fake()->create('spine.pdf', 20, 'application/pdf')])
        ->assertSessionHasErrors('image');

    expect($book->refresh()->spine_path)->toBeNull();
    Storage::disk('local')->assertMissing("spines/{$book->id}.webp");
});

test('uploading a spine rejects a HEIC photo', function () {
    $book = Book::factory()->create();

    $this->post(route('spines.store', $book), ['image' => UploadedFile::fake()->create('spine.heic', 20, 'image/heic')])
        ->assertSessionHasErrors(['image' => 'Use uma foto em JPG, PNG ou WebP.']);

    expect($book->refresh()->spine_path)->toBeNull();
});

test('saving a spine returns false when the photo cannot be decoded', function () {
    $book = Book::factory()->create();

    $saved = app(SpineStore::class)->save($book, UploadedFile::fake()->create('spine.jpg', 20));

    expect($saved)->toBeFalse()
        ->and($book->refresh()->spine_path)->toBeNull();
    Storage::disk('local')->assertMissing("spines/{$book->id}.webp");
});

test('uploading a spine rejects a file over 3 MB', function () {
    $book = Book::factory()->create();

    $this->post(route('spines.store', $book), ['image' => UploadedFile::fake()->image('spine.jpg')->size(3073)])
        ->assertSessionHasErrors('image');

    expect($book->refresh()->spine_path)->toBeNull();
});

test('replacing a spine deletes the previous file and bumps the version', function () {
    $book = Book::factory()->create();
    $this->post(route('spines.store', $book), ['image' => spineFile('first.png', 600, 900)]);
    $firstContents = Storage::disk('local')->get("spines/{$book->id}.webp");

    $this->post(route('spines.store', $book), ['image' => spineFile('second.png', 300, 900)]);

    expect($book->refresh())
        ->spine_path->toBe("spines/{$book->id}.webp")
        ->spine_version->toBe(2);
    expect(Storage::disk('local')->get("spines/{$book->id}.webp"))->not->toBe($firstContents);
});

test('uploading a spine does not touch the book timestamps', function () {
    $book = Book::factory()->create();
    $updatedAt = $book->updated_at;

    $this->post(route('spines.store', $book), ['image' => spineFile()]);

    expect($book->refresh()->updated_at->equalTo($updatedAt))->toBeTrue();
});

test('destroying a spine deletes the file and clears the path', function () {
    $book = Book::factory()->create();
    $this->post(route('spines.store', $book), ['image' => spineFile()]);

    $this->delete(route('spines.destroy', $book))->assertRedirect();

    Storage::disk('local')->assertMissing("spines/{$book->id}.webp");
    expect($book->refresh()->spine_path)->toBeNull();
});

test('the spine is served with a long cache lifetime', function () {
    $book = Book::factory()->create();
    $this->post(route('spines.store', $book), ['image' => spineFile()]);

    $response = $this->get(route('spines.show', $book))->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('max-age=31536000');
});

test('a book without a spine has no spine file to serve', function () {
    $book = Book::factory()->create();

    $this->get(route('spines.show', $book))->assertNotFound();
});

test('the spine url changes with the version', function () {
    $book = Book::factory()->create();
    expect(BookPresenter::spine($book)['spine_url'])->toBeNull();

    $this->post(route('spines.store', $book), ['image' => spineFile('first.png')]);
    $firstUrl = BookPresenter::spine($book->refresh())['spine_url'];

    $this->post(route('spines.store', $book), ['image' => spineFile('second.png')]);
    $secondUrl = BookPresenter::spine($book->refresh())['spine_url'];

    expect($firstUrl)->toBe(route('spines.show', $book, absolute: false).'?v=1')
        ->and($secondUrl)->toBe(route('spines.show', $book, absolute: false).'?v=2');
});

test('saving a spine stores the width-to-height ratio of the stored webp', function () {
    $book = Book::factory()->create();

    $this->post(route('spines.store', $book), ['image' => spineFile('spine.jpg', 601, 907)]);

    $stored = getimagesizefromstring(Storage::disk('local')->get("spines/{$book->id}.webp"));
    expect($book->refresh()->spine_ratio)->toBe(round($stored[0] / $stored[1], 4));
});

test('removing a spine clears its ratio and keeps the version', function () {
    $book = Book::factory()->create();
    $this->post(route('spines.store', $book), ['image' => spineFile()]);

    $this->delete(route('spines.destroy', $book));

    expect($book->refresh())
        ->spine_ratio->toBeNull()
        ->spine_version->toBe(1);
});

test('the spine payload carries the ratio of the stored photo', function () {
    $book = Book::factory()->create();
    $this->post(route('spines.store', $book), ['image' => spineFile()]);
    $book->refresh();

    expect(BookPresenter::spine($book)['spine_ratio'])->toBe($book->spine_ratio)
        ->and(BookPresenter::detail($book)['spine_ratio'])->toBe($book->spine_ratio);
});

test('the spine payload has a null ratio when the book has no photo', function () {
    $book = Book::factory()->create();

    expect(BookPresenter::spine($book))->toHaveKey('spine_ratio')->and(BookPresenter::spine($book)['spine_ratio'])->toBeNull()
        ->and(BookPresenter::detail($book))->toHaveKey('spine_ratio')->and(BookPresenter::detail($book)['spine_ratio'])->toBeNull();
});

test('a photo stored before the ratio existed has a null ratio', function () {
    $book = Book::factory()->create(['spine_path' => 'spines/legacy.webp', 'spine_ratio' => null]);

    expect(BookPresenter::spine($book)['spine_ratio'])->toBeNull();
});

test('deleting the book removes its spine file', function () {
    $book = Book::factory()->create();
    $this->post(route('spines.store', $book), ['image' => spineFile()]);

    $this->delete(route('books.destroy', $book))->assertRedirect();

    Storage::disk('local')->assertMissing("spines/{$book->id}.webp");
});
