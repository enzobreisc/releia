<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpineRequest;
use App\Models\Book;
use App\Services\SpineStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookSpineController extends Controller
{
    public function store(StoreSpineRequest $request, Book $book, SpineStore $spines): RedirectResponse
    {
        if (! $spines->save($book, $request->file('image'))) {
            return back()->withErrors(['image' => __('Não foi possível ler esta foto.')]);
        }

        return back();
    }

    public function destroy(Book $book, SpineStore $spines): RedirectResponse
    {
        $spines->remove($book);

        return back();
    }

    public function show(Book $book): StreamedResponse
    {
        abort_if($book->spine_path === null || ! Storage::disk('local')->exists($book->spine_path), 404);

        // The URL carries a version (?v=), so the photo can be cached for a long time.
        return Storage::disk('local')->response($book->spine_path, headers: [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
