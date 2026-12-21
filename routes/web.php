<?php

use App\Http\Controllers\AmazonCoverController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AssistantProposalController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\AuthorPhotoController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCoverController;
use App\Http\Controllers\BookPostureController;
use App\Http\Controllers\BookshelfController;
use App\Http\Controllers\BookSpineController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\GoogleBooksKeyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LiveSessionController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\QuickLogBookController;
use App\Http\Controllers\QuickLogController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\ReadingSessionController;
use App\Http\Controllers\SampleLibraryController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShelfOrderController;
use App\Http\Controllers\ShoppingController;
use App\Http\Controllers\ShoppingCoverController;
use App\Http\Controllers\SpinePhotoConversionController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\UndoController;
use App\Http\Controllers\WrappedController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/sample-library', [SampleLibraryController::class, 'store'])->name('sample-library.store');

// Global search
Route::get('/search', SearchController::class)->name('search');

// Library and books
Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
Route::get('/library/add', [BookController::class, 'create'])->name('books.create');
Route::post('/library', [BookController::class, 'store'])->name('books.store');
Route::get('/library/amazon-cover', AmazonCoverController::class)->name('books.amazonCover');
Route::get('/library/{book}', [BookController::class, 'show'])->whereNumber('book')->name('books.show');
Route::patch('/library/{book}', [BookController::class, 'update'])->whereNumber('book')->name('books.update');
Route::delete('/library/{book}', [BookController::class, 'destroy'])->whereNumber('book')->name('books.destroy');
Route::patch('/library/{book}/reading', [ReadingController::class, 'update'])->whereNumber('book')->name('books.reading');
Route::patch('/library/{book}/position', [ShelfOrderController::class, 'move'])->whereNumber('book')->name('books.move');
Route::patch('/library/{book}/posture', [BookPostureController::class, 'update'])->whereNumber('book')->name('books.posture');
Route::get('/library/{book}/cover', BookCoverController::class)->whereNumber('book')->name('books.cover');
Route::post('/books/{book}/spine', [BookSpineController::class, 'store'])->whereNumber('book')->name('spines.store');
Route::get('/books/{book}/spine', [BookSpineController::class, 'show'])->whereNumber('book')->name('spines.show');
Route::delete('/books/{book}/spine', [BookSpineController::class, 'destroy'])->whereNumber('book')->name('spines.destroy');
Route::post('/spine-photo/convert', SpinePhotoConversionController::class)->name('spines.convert');
Route::post('/library/{book}/start', [ReadingController::class, 'start'])->whereNumber('book')->name('books.start');
Route::post('/library/{book}/reread', [ReadingController::class, 'reread'])->whereNumber('book')->name('books.reread');

// Bookcase
Route::post('/bookshelves', [BookshelfController::class, 'store'])->name('bookshelves.store');
Route::patch('/bookshelves/{bookshelf}', [BookshelfController::class, 'update'])->whereNumber('bookshelf')->name('bookshelves.update');
Route::delete('/bookshelves/{bookshelf}', [BookshelfController::class, 'destroy'])->whereNumber('bookshelf')->name('bookshelves.destroy');

// Authors
Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');
Route::get('/authors/{author}', [AuthorController::class, 'show'])->whereNumber('author')->name('authors.show');
Route::get('/authors/{author}/works', [AuthorController::class, 'works'])->whereNumber('author')->name('authors.works');
Route::get('/authors/{author}/photo', [AuthorPhotoController::class, 'show'])->whereNumber('author')->name('authors.photo');
Route::get('/authors/{author}/look-up-photo', [AuthorPhotoController::class, 'lookUp'])->whereNumber('author')->name('authors.lookUpPhoto');

// Readings and undo
Route::post('/readings/{reading}/finish', [ReadingController::class, 'finish'])->whereNumber('reading')->name('readings.finish');
Route::post('/readings/{reading}/abandon', [ReadingController::class, 'abandon'])->whereNumber('reading')->name('readings.abandon');
Route::post('/readings/{reading}/reopen', [ReadingController::class, 'reopen'])->whereNumber('reading')->name('readings.reopen');
Route::patch('/readings/{reading}/dates', [ReadingController::class, 'dates'])->whereNumber('reading')->name('readings.dates');
Route::delete('/readings/{reading}', [ReadingController::class, 'destroy'])->whereNumber('reading')->name('readings.destroy');
Route::post('/undo/{token}', UndoController::class)->where('token', '[A-Za-z0-9]+')->name('undo');

// Reading sessions and live session
Route::post('/library/{book}/sessions', [ReadingSessionController::class, 'store'])->whereNumber('book')->name('sessions.store');
Route::patch('/sessions/{session}', [ReadingSessionController::class, 'update'])->whereNumber('session')->name('sessions.update');
Route::delete('/sessions/{session}', [ReadingSessionController::class, 'destroy'])->whereNumber('session')->name('sessions.destroy');
Route::get('/live-session', [LiveSessionController::class, 'show'])->name('live-session.show');
Route::post('/library/{book}/live-session', [LiveSessionController::class, 'start'])->whereNumber('book')->name('live-session.start');
Route::patch('/live-session/page', [LiveSessionController::class, 'movePage'])->name('live-session.page');
Route::post('/live-session/pause', [LiveSessionController::class, 'pause'])->name('live-session.pause');
Route::post('/live-session/resume', [LiveSessionController::class, 'resume'])->name('live-session.resume');
Route::post('/live-session/finish', [LiveSessionController::class, 'finish'])->name('live-session.finish');
Route::delete('/live-session', [LiveSessionController::class, 'discard'])->name('live-session.discard');

// Quick log
Route::get('/quick-log', [QuickLogController::class, 'show'])->name('quick-log');
Route::post('/quick-log', [QuickLogController::class, 'store'])->name('quick-log.store');
Route::get('/quick-log/timer', [QuickLogController::class, 'status'])->name('quick-log.timer.status');
Route::post('/quick-log/timer', [QuickLogController::class, 'start'])->name('quick-log.timer.start');
Route::post('/quick-log/timer/pause', [QuickLogController::class, 'pause'])->name('quick-log.timer.pause');
Route::post('/quick-log/timer/resume', [QuickLogController::class, 'resume'])->name('quick-log.timer.resume');
Route::post('/quick-log/timer/finish', [QuickLogController::class, 'finish'])->name('quick-log.timer.finish');
Route::delete('/quick-log/timer', [QuickLogController::class, 'discard'])->name('quick-log.timer.discard');
Route::post('/quick-log/books', [QuickLogController::class, 'startBook'])->name('quick-log.books');
Route::get('/quick-log/add', [QuickLogBookController::class, 'show'])->name('quick-log.add');
Route::post('/quick-log/add', [QuickLogBookController::class, 'store'])->name('quick-log.add.store');

// Profile, settings, timeline and stats
Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::post('/profile/pins', [ProfileController::class, 'pin'])->name('profile.pins.store');
Route::delete('/profile/pins/{book}', [ProfileController::class, 'unpin'])->whereNumber('book')->name('profile.pins.destroy');
Route::get('/settings', [SettingsController::class, 'show'])->name('settings.show');
Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
Route::put('/settings/google-books-key', [GoogleBooksKeyController::class, 'update'])->name('settings.google-books-key.update');
Route::delete('/settings/google-books-key', [GoogleBooksKeyController::class, 'destroy'])->name('settings.google-books-key.destroy');
Route::get('/timeline', [TimelineController::class, 'index'])->name('timeline.index');
Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');
Route::get('/wrapped', [WrappedController::class, 'show'])->name('wrapped.show');

// Notes
Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
Route::patch('/notes/{note}', [NoteController::class, 'update'])->whereNumber('note')->name('notes.update');
Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->whereNumber('note')->name('notes.destroy');

// Queue
Route::get('/queue', [QueueController::class, 'index'])->name('queue.index');
Route::post('/queue/books', [QueueController::class, 'store'])->name('queue.store');
Route::patch('/queue/order', [QueueController::class, 'reorder'])->name('queue.reorder');
Route::delete('/queue/{queueItem}', [QueueController::class, 'destroy'])->whereNumber('queueItem')->name('queue.destroy');
Route::delete('/queue/books/{book}', [QueueController::class, 'destroyBook'])->whereNumber('book')->name('queue.books.destroy');

// Shopping
Route::get('/shopping', [ShoppingController::class, 'index'])->name('shopping.index');
Route::post('/shopping', [ShoppingController::class, 'store'])->name('shopping.store');
Route::post('/shopping/buy', [ShoppingController::class, 'buyMany'])->name('shopping.buy-many');
Route::delete('/shopping', [ShoppingController::class, 'destroyMany'])->name('shopping.destroy-many');
Route::patch('/shopping/{shoppingItem}', [ShoppingController::class, 'update'])->whereNumber('shoppingItem')->name('shopping.update');
Route::get('/shopping/{shoppingItem}/cover', ShoppingCoverController::class)->whereNumber('shoppingItem')->name('shopping.cover');
Route::post('/shopping/{shoppingItem}/price', [ShoppingController::class, 'lookupPrice'])->whereNumber('shoppingItem')->name('shopping.price');
Route::post('/shopping/{shoppingItem}/open', [ShoppingController::class, 'open'])->whereNumber('shoppingItem')->name('shopping.open');
Route::delete('/shopping/{shoppingItem}', [ShoppingController::class, 'destroy'])->whereNumber('shoppingItem')->name('shopping.destroy');
Route::post('/library/{book}/shopping', [ShoppingController::class, 'fromBook'])->whereNumber('book')->name('books.shopping');
Route::post('/shopping/{shoppingItem}/buy', [ShoppingController::class, 'buy'])->whereNumber('shoppingItem')->name('shopping.buy');
Route::post('/shopping/{shoppingItem}/unbuy', [ShoppingController::class, 'unbuy'])->whereNumber('shoppingItem')->name('shopping.unbuy');
Route::patch('/shopping/{shoppingItem}/priority', [ShoppingController::class, 'priority'])->whereNumber('shoppingItem')->name('shopping.priority');
Route::put('/shopping/preference', [ShoppingController::class, 'preference'])->name('shopping.preference');

// Suggestions
Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions.index');
Route::get('/suggestions/{recommendation}/editions', [SuggestionController::class, 'editions'])->whereNumber('recommendation')->name('suggestions.editions');
Route::patch('/suggestions/{recommendation}/accept', [SuggestionController::class, 'accept'])->whereNumber('recommendation')->name('suggestions.accept');
Route::patch('/suggestions/{recommendation}/already-read', [SuggestionController::class, 'alreadyRead'])->whereNumber('recommendation')->name('suggestions.already-read');
Route::patch('/suggestions/{recommendation}/dismiss', [SuggestionController::class, 'dismiss'])->whereNumber('recommendation')->name('suggestions.dismiss');

// Assistant
Route::get('/assistant', [AssistantController::class, 'index'])->name('assistant.index');
Route::post('/assistant', [AssistantController::class, 'store'])->name('assistant.store');
Route::get('/assistant/{conversation}', [AssistantController::class, 'show'])->whereNumber('conversation')->name('assistant.show');
Route::post('/assistant/{conversation}/messages', [AssistantController::class, 'send'])->whereNumber('conversation')->name('assistant.messages.store');
Route::get('/assistant/{conversation}/turn', [AssistantController::class, 'turn'])->whereNumber('conversation')->name('assistant.turn');
Route::delete('/assistant/{conversation}/book', [AssistantController::class, 'forgetBook'])->whereNumber('conversation')->name('assistant.book.destroy');
Route::delete('/assistant/{conversation}', [AssistantController::class, 'destroy'])->whereNumber('conversation')->name('assistant.destroy');
Route::post('/assistant/proposals/confirm', [AssistantProposalController::class, 'confirm'])->name('assistant.proposals.confirm');
Route::post('/assistant/proposals/discard', [AssistantProposalController::class, 'discard'])->name('assistant.proposals.discard');

// Goal
Route::put('/goal', [GoalController::class, 'update'])->name('goal.update');
