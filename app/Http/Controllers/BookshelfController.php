<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBookshelfRequest;
use App\Models\Bookshelf;
use App\Services\Bookcase;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;

class BookshelfController extends Controller
{
    public function store(SaveBookshelfRequest $request, Bookcase $bookcase): RedirectResponse
    {
        $bookcase->addShelf($request->shelfName());

        return back();
    }

    public function update(SaveBookshelfRequest $request, Bookshelf $bookshelf): RedirectResponse
    {
        $bookshelf->update(['name' => $request->shelfName()]);

        return back();
    }

    public function destroy(Bookshelf $bookshelf, Bookcase $bookcase): RedirectResponse
    {
        $bookcase->removeShelf($bookshelf);

        Toast::success(__('Prateleira apagada'), $bookshelf->name);

        return back();
    }
}
