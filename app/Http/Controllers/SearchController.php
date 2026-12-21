<?php

namespace App\Http\Controllers;

use App\Http\Presenters\SearchPresenter;
use App\Http\Requests\SearchLibraryRequest;
use App\Models\Author;
use App\Models\Book;
use App\Services\LibrarySearch;
use Illuminate\Http\JsonResponse;

class SearchController extends Controller
{
    public function __invoke(SearchLibraryRequest $request, LibrarySearch $search): JsonResponse
    {
        $results = $search->search($request->searchQuery());

        return response()->json([
            'books' => $results['books']->map(fn (Book $book) => SearchPresenter::book($book))->values(),
            'authors' => $results['authors']->map(fn (Author $author) => SearchPresenter::author($author))->values(),
        ]);
    }
}
