<?php

namespace App\Http\Controllers;

use App\Http\Presenters\BookPresenter;
use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Services\BookScanService;
use App\Services\LibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuickLogBookController extends Controller
{
    private const ADDED_SESSION_KEY = 'quick_log_added_book_ids';

    public function show(Request $request, BookScanService $scan): Response
    {
        $result = $scan->resolve((string) $request->string('isbn'));

        return Inertia::render('quick-log-add', [
            'outcome' => $result->outcome->value,
            'isbn' => $result->isbn,
            'candidate' => $result->candidate === null ? null : BookPresenter::candidates([$result->candidate])[0],
            'owned' => $result->owned === null ? null : BookPresenter::card($result->owned),
            'added' => $this->addedInThisRound($request),
        ]);
    }

    public function store(StoreBookRequest $request, LibraryService $library): RedirectResponse
    {
        /** @var array{title: string, status: string} $data */
        $data = $request->validated();

        $book = $library->add($data);
        $request->session()->push(self::ADDED_SESSION_KEY, $book->id);

        return to_route('quick-log.add');
    }

    /** @return list<array<string, mixed>> */
    private function addedInThisRound(Request $request): array
    {
        /** @var list<int> $ids */
        $ids = $request->session()->get(self::ADDED_SESSION_KEY, []);

        $books = Book::query()
            ->with(['authors', 'currentReading'])
            ->whereIn('id', $ids)
            ->latest('id')
            ->get();

        return array_values($books->map(fn (Book $book): array => BookPresenter::card($book))->all());
    }
}
