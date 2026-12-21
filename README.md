<p align="center">
  <img src="brand/releia-logo-pack/png/app-icon/app-icon-dark-macos-512.png" alt="releia" width="112">
</p>

<h1 align="center">releia</h1>

<p align="center">
  A personal macOS app to catalog the physical books you read and turn your reading into stats, notes and suggestions.
</p>

<p align="center">
  <a href="https://github.com/enzobreisc/releia/actions/workflows/tests.yml"><img src="https://github.com/enzobreisc/releia/actions/workflows/tests.yml/badge.svg" alt="tests"></a>
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black" alt="React 19">
  <img src="https://img.shields.io/badge/license-MIT-blue" alt="MIT license">
</p>

<p align="center">
  English · <a href="README.pt-BR.md">Português</a> · <a href="https://enzobreisc.github.io/releia/">Live demo</a>
</p>

![releia demo: search a book, add it to the library, browse the shelf and open the statistics](docs/demo.gif)

## Live demo

**[Try the web demo](https://enzobreisc.github.io/releia/)**: the same interface running in your browser against a sample library, with nothing to install. It also has a phone layout for narrow screens.

- The main flows work: library and shelves, adding books, reading sessions, notes, stats, timeline, queue, shopping list and suggestions. The sample suggestions come ready-made.
- Your library stays in your browser's local storage and is never sent to a server; "Restore data" brings the sample library back. Book searches still go from the browser to Open Library and BrasilAPI.
- Some things only work in the app: the menu bar window, the phone quick log over Tailscale, Google Books lookups, price lookups and spine scanning.
- How it works: the demo reuses the React pages from `resources/js`. The Laravel presenters are ported to TypeScript (`demo/src/presenters`) and checked against golden pages exported from the PHP app, and the user flows (add, read, shop, undo) are replayed from scenarios recorded from the app. Details in [demo/README.md](demo/README.md).

## Features

- **Add books in seconds** by ISBN or title: metadata and covers come from Open Library, Google Books and BrasilAPI, and are cached locally. A cover can also be taken from an Amazon product link.
- **Log reading sessions** on the home page: drag the bar or type the page you are on, use +10, +25 or +50 to jump ahead, and press "I'm done" to finish. Press "Start session" to time the reading. A menu bar window, opened by a global shortcut (`⌘⇧L` by default), logs a session without leaving what you are doing.
- **Log from your phone**: the same quick log installs on the home screen as a web app and talks to the Mac over [Tailscale](https://tailscale.com), sharing its database. It records the page you are on, optionally timed with a stopwatch, adds books by scanning their barcode through an iOS Shortcut, and a lock screen widget counts the current session ([setup](docs/mobile-quick-log.md)).
- **Library** as a cover grid or a bookcase of named shelves: the bookcase starts with five empty shelves, where you create, rename and remove shelves and drag each book wherever you like, in any order; books without a shelf wait in a "No shelf" tray. Spines are drawn from the real edition's cover with a look per publisher.
- **Spine scanning** from a photo of the shelf (iPhone HEIC photos are converted automatically with the macOS `sips` tool): mark the four corners of a spine with a magnifier loupe, and the app flattens the perspective and fits the result to the bookcase's spine shape. "Save and scan the next" walks through every book without a photo, and a lying book turns the same photo 90 degrees.
- **Book page** with every reading, its sessions, Markdown notes and a review per reading; rereads are tracked separately.
- **Statistics**: books and pages per month, pace, yearly goal forecast, top genres and authors, and a reading calendar heat map.
- **Wrapped**: a yearly summary that can be exported as four images.
- **Profile and Settings**: the profile is a portrait of the reader, with totals, pinned books, the year's spines and reading calendar. Goals, language and the Google Books key live on a Settings page.
- **Queue, shopping list and suggestions**: plan what to read next, track the lowest price of a wanted edition on Estante Virtual, and get suggestions, each with its reason, from the books you rated highly, the ones you want to read and your shopping list. To ask for something specific, such as "more Dostoevsky, but short", ask the Assistant.
- **Authors and timeline**: per-author reading stats with photos from Open Library or Wikipedia, and a timeline of readings by year.
- **Bilingual interface** in Portuguese and English, including dates, numbers and money.
- **Offline first**: everything lives in a local SQLite database and covers are downloaded to disk, so the app keeps working without a connection.

## Screenshots

| Library                                  | Bookcase                                   |
| ---------------------------------------- | ------------------------------------------ |
| ![Library](docs/screenshots/library.png) | ![Bookcase](docs/screenshots/bookcase.png) |
| ![Book](docs/screenshots/book.png)       | ![Statistics](docs/screenshots/stats.png)  |
| ![Wrapped](docs/screenshots/wrapped.png) | ![Home](docs/screenshots/home.png)         |
| ![Profile](docs/screenshots/profile.png) |                                            |

<sub>Screenshots use the sample library of the web demo (`demo/export/seed.php`).</sub>

## Technical highlights

- **A Laravel app shipped as a native desktop app.** [NativePHP](https://nativephp.com) bundles PHP and the app into Electron, so the same codebase renders an Inertia + React UI, owns the window, the menu bar icon and the global shortcut ([`app/Native/QuickLog.php`](app/Native/QuickLog.php)).
- **One screen, two shells.** The quick log page runs both in the menu bar window and as an installable PWA on the phone: a `launchd` agent serves it over the tailnet against the desktop app's SQLite file and storage, and the page switches to touch-sized controls when it is not inside the native app.
- **Metadata lookup behind a single contract.** Each source implements [`MetadataProvider`](app/Services/BookLookup/MetadataProvider.php). [`BookLookupService`](app/Services/BookLookupService.php) asks Open Library first and lets BrasilAPI and Google Books fill gaps or act as fallbacks, caching the results, so a new source is one class. Editions from the publishers already in your library are listed and suggested first.
- **Explainable suggestions.** [`RecommendationService`](app/Services/RecommendationService.php) starts from your highly rated books and from what you want to read or buy, looks for other works by the same authors, reading further Open Library pages until it has twenty new ones, keeps at most three works by the same author, brings back at most one ignored suggestion per search, and ranks candidates by score ([`ScoredRanker`](app/Services/Recommendation/ScoredRanker.php)). Every suggestion carries the reason it was made, and searches are time-boxed and cached.
- **Thin controllers, rich services.** Business rules live in services, and presenters shape the props each Inertia page receives.
- **Thin pages, small components.** Each React page only composes components that live in a folder named after it; state sits in `use-*` hooks and pure helpers in `lib/`, so no page is a thousand-line file.
- **i18n where the key is the source text.** Strings are written in Portuguese and translated in [`lang/en.json`](lang/en.json); the type check fails on a missing React key and a feature test fails on a missing PHP key.
- **Quality gates in CI.** Pint, PHPStan, Pest feature tests, Vite+ lint and format, and `tsc` run on every push to `main` and on every pull request. The web demo is built and deployed to GitHub Pages on each push to `main`.

## Stack

| Layer     | Choice                                   |
| --------- | ---------------------------------------- |
| Backend   | Laravel 13, PHP 8.4                      |
| Desktop   | NativePHP Desktop 2 (Electron)           |
| Mobile    | PWA served over Tailscale                |
| Database  | SQLite                                   |
| Front end | Inertia 3, React 19, TypeScript          |
| Styling   | Tailwind CSS 4                           |
| Quality   | Pest, PHPStan, Pint, Vite+ lint/fmt, tsc |

## Install

Download the latest `.dmg` from [Releases](https://github.com/enzobreisc/releia/releases/latest) (Apple Silicon) and drag **releia** to Applications.

The app is not notarized by Apple, so macOS blocks the first launch. Open **System Settings → Privacy & Security** and click **Open Anyway**. If macOS reports that the app is damaged, remove the quarantine flag:

```bash
xattr -dr com.apple.quarantine /Applications/releia.app
```

To log sessions from your phone, follow [docs/mobile-quick-log.md](docs/mobile-quick-log.md).

## Google Books key (optional)

Without a key, Google Books shares a daily quota among everyone and often refuses requests; Open Library and BrasilAPI keep working. To use your own quota, create a [Books API key](https://developers.google.com/books/docs/v1/using#APIKey) and paste it on the Settings page. It is stored encrypted in the local database and is never part of the published app. In development, `GOOGLE_BOOKS_API_KEY` in `.env` also works.

## Assistant (optional)

The Assistant is a chat about your library. It answers from your books, notes, queue, shopping list and reading stats, and it can look up books you do not own, authors and prices. The model runs on your Mac through [Ollama](https://ollama.com). The data that leaves the machine is the search terms sent to Open Library, the ISBN sent to Estante Virtual for prices and, when you set up web search, the question terms sent to your own SearXNG instance, which forwards them to the search engines it uses.

Setup:

```bash
brew install ollama
brew services start ollama
ollama pull qwen3.5:4b   # about 4 GB on disk, about 6 GB in memory
```

Web search (optional): run [SearXNG](https://docs.searxng.org) locally, enable the `json` format under `search.formats` in its `settings.yml`, and point the app to it with `SEARXNG_URL` (default `http://localhost:8888`, `SEARXNG_TIMEOUT=8` seconds).

The defaults are `OLLAMA_URL=http://localhost:11434`, `OLLAMA_CHAT_MODEL=qwen3.5:4b`, `OLLAMA_CHAT_TIMEOUT=60` (seconds per model request), `OLLAMA_CONTEXT_TOKENS=16384` and `OLLAMA_ANSWER_TOKENS=1024`, and they can be changed in `.env`. The context must hold the system prompt and the tool definitions (about 5,000 tokens): Ollama rejects every request when it does not. The app asks the model not to think (`think: false`), so pick a model that honors it: printed reasoning gets in the way of tool calls.

| Tool                | What it does                                                                             | Reads or proposes                   |
| ------------------- | ---------------------------------------------------------------------------------------- | ----------------------------------- |
| `search_library`    | Finds books you have by author, title, status, rating, pages or finish date              | Reads your library                  |
| `get_queue`         | Lists the reading queue in order, with the total pages                                   | Reads your library                  |
| `get_shopping_list` | Lists wanted books with estimated price and store; bought ones are hidden unless asked   | Reads your library                  |
| `reading_stats`     | Totals, counts by status, average rating, most read authors and books finished in a year | Reads your library                  |
| `search_notes`      | Searches your notes by text, book, tag or kind                                           | Reads your library                  |
| `find_books`        | Searches Open Library for books you do not have, by author or subject                    | Reads Open Library                  |
| `lookup_author`     | Facts about an author from Open Library, and what you have by them                       | Reads Open Library and your library |
| `lookup_price`      | Lowest current price of a book at Estante Virtual                                        | Reads Estante Virtual               |
| `web_search`        | Searches the web for news, releases, awards and anything outside the library             | Reads the web through SearXNG       |
| `propose_action`    | Proposes adding a book to the queue or shopping list, or marking it as want to read      | Proposes                            |

The Assistant never changes your data on its own. `propose_action` shows a proposal card in the chat, and the book is added or marked only after you confirm it; you can also discard the proposal.

How a turn runs:

- Each message runs as a background job in the queue worker that NativePHP starts. The built-in PHP server handles one request at a time, so the page polls the progress every second and shows each tool as it runs.
- A turn starts no new round after 45 seconds, and it gets at most five rounds of model and tool calls. Past that limit, the answer says the time ran out.
- If Ollama is not running or the model was not pulled, the page says so, and the rest of the app keeps working.
- Answers are in the interface language (Brazilian Portuguese or English), from the saved setting; the queue worker applies it before each turn.
- Conversations and their proposals are stored in the local SQLite database. Each answer lists the tools it used.

Limitations:

- New books come from Open Library editions in Portuguese with a Brazilian ISBN, so each one can be looked up and bought here. That is why a search by a foreign author can return only a few books.
- Prices come from Estante Virtual, which has no API and may block automated requests. When that happens, the Assistant says it could not check the price, without saying the book is unavailable.
- Web search needs a SearXNG instance (see below); without one, the Assistant says it could not search.
- A 4B model still makes mistakes. Answers about your library come from the tools and are shown with the tools used; check them against the page when it matters.

## Development

Requirements: PHP 8.4, Composer, Node 22+.

```bash
composer setup        # install dependencies, generate APP_KEY, migrate and build
composer native:dev   # run the app in a native window (needs an interactive terminal)
composer dev          # or run only the web server at http://localhost:8000
```

To explore the app with data, seed the demo library:

```bash
php artisan db:seed --class=DemoSeeder
```

In development (`APP_DEBUG=true`) the native app uses `database/nativephp.sqlite`, separate from the `database/database.sqlite` used by `composer dev`. It is created and migrated on first launch; after adding migrations, run `php artisan native:migrate`.

| Command                                   | What it runs                                                                  |
| ----------------------------------------- | ----------------------------------------------------------------------------- |
| `composer test`                           | Pint, PHPStan and Pest                                                        |
| `npm run check`                           | front-end lint and formatting                                                 |
| `npm run types:check`                     | TypeScript type check                                                         |
| `php artisan native:build mac`            | builds the `.app`, `.dmg` and `.zip`                                          |
| `npm run demo:test`                       | web demo tests against the golden pages (run `bash demo/export/run.sh` first) |
| `npm run demo:build`                      | builds the web demo into `dist-demo/`                                         |
| `php artisan releia:suggestions`          | searches new suggestions                                                      |
| `php artisan releia:lookup "…"`           | searches book metadata without saving it                                      |
| `php artisan releia:fill-shopping-prices` | looks up prices for the shopping list                                         |

## Project structure

```
app/
  Enums/                ReadingStatus, BookSource, Locale…
  Http/Controllers/     one thin controller per screen
  Http/Presenters/      shape the props sent to each Inertia page
  Models/               Book, Reading, ReadingSession, Note…
  Native/               menu bar window and global shortcut
  Services/             domain logic: lookup, readings, stats, suggestions…
    Ai/                 the Assistant: chat, tools and the local model
    BookLookup/         metadata providers (Open Library, Google Books, BrasilAPI)
    PriceLookup/        shopping list prices (Estante Virtual)
    Recommendation/     suggestion search and ranking
  Console/Commands/     releia:suggestions, releia:lookup…
resources/js/
  pages/                one Inertia page per screen, kept thin
  components/           shared UI, plus one folder per page (book/, stats/…)
  hooks/                state and side effects extracted from components
  lib/                  pure helpers: formatting, dates, routes, i18n
lang/en.json            English translations
demo/                   web demo: sample data, golden pages, browser shell
tests/Feature/          behavior tests per feature
```

## License

[MIT](LICENSE)
