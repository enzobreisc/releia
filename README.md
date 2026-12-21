<p align="center">
  <img src="brand/releia-logo-pack/png/app-icon/app-icon-dark-macos-512.png" alt="releia" width="112">
</p>

<h1 align="center">releia</h1>

<p align="center">
  A personal macOS app to catalog the physical books you read and turn your reading into stats, notes and suggestions. It has a local assistant that answers from your own library.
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

## Contents

- [Why this exists](#why-this-exists)
- [Live demo](#live-demo)
- [Features](#features)
- [Screenshots](#screenshots)
- [Architecture](#architecture)
- [Assistant](#assistant)
- [Mobile](#mobile)
- [Engineering](#engineering)
- [Install](#install)
- [Development](#development)
- [Documentation](#documentation)

## Why this exists

I read physical books and wanted one place for the library, the reading log, the notes and the next purchase, without an account and without my data living on someone else's server. Releia is that place: a Laravel app packaged as a Mac app, with a local SQLite database and a local language model.

It is also a portfolio project, so the code is held to a written standard ([CLAUDE.md](CLAUDE.md)) and the decisions behind it are recorded in [docs/adr](docs/adr/README.md).

## Live demo

**[Try the web demo](https://enzobreisc.github.io/releia/)**: the same interface running in your browser against a sample library, with nothing to install. It also has a phone layout for narrow screens.

- The main flows work: library and shelves, adding books, reading sessions, notes, stats, timeline, queue, shopping list and suggestions. The sample suggestions come ready-made.
- Your library stays in your browser's local storage and is never sent to a server; "Restore data" brings the sample library back. Book searches still go from the browser to Open Library and BrasilAPI.
- Some things only work in the app: the menu bar window, the phone quick log over Tailscale, Google Books lookups, price lookups and spine scanning.
- How it works: the demo reuses the React pages from `resources/js`. The Laravel presenters are ported to TypeScript (`demo/src/presenters`) and checked against golden pages exported from the PHP app, and the user flows (add, read, shop, undo) are replayed from scenarios recorded from the app. Details in [demo/README.md](demo/README.md).

## Features

- **Add books in seconds** by ISBN or title: metadata and covers come from Open Library, Google Books and BrasilAPI, and are cached locally. A cover can also be taken from an Amazon product link.
- **Find anything from the keyboard**: the command palette searches books and authors as you type, as well as jumping between screens ([details](docs/command-palette.md)).
- **Start with a sample library**: an empty library opens to a short welcome with three first steps and an opt-in sample library, loaded only when no book exists.
- **Log reading sessions** on the home page: drag the bar or type the page you are on, use +10, +25 or +50 to jump ahead, and press "I'm done" to finish. Press "Start session" to time the reading. A menu bar window, opened by a global shortcut (`⌘⇧L` by default), logs a session without leaving what you are doing.
- **Log from your phone**: the same quick log installs on the home screen and talks to the Mac over [Tailscale](https://tailscale.com). See [Mobile](#mobile).
- **Library** as a cover grid or a bookcase of named shelves: the bookcase starts with five empty shelves, where you create, rename and remove shelves and drag each book wherever you like, in any order; books without a shelf wait in a "No shelf" tray. Spines are drawn from the real edition's cover with a look per publisher.
- **Spine scanning** from a photo of the shelf (iPhone HEIC photos are converted automatically with the macOS `sips` tool): mark the four corners of a spine with a magnifier loupe, and the app flattens the perspective and fits the result to the bookcase's spine shape. "Save and scan the next" walks through every book without a photo, and a lying book turns the same photo 90 degrees.
- **Book page** with every reading, its sessions, Markdown notes and a review per reading; rereads are tracked separately.
- **Statistics**: books and pages per month, pace, yearly goal forecast, top genres and authors, and a reading calendar heat map.
- **Wrapped**: a yearly summary that can be exported as four images.
- **Profile and Settings**: the profile is a portrait of the reader, with totals, pinned books, the year's spines and reading calendar. Goals, language and the Google Books key live on a Settings page.
- **Queue, shopping list and suggestions**: plan what to read next, track the lowest price of a wanted edition on Estante Virtual, and get suggestions, each with its reason, from the books you rated highly, the ones you want to read and your shopping list.
- **Assistant**: a chat about your library, backed by a local model, that can also open on a single book and continue a turn that ran out of time. See [Assistant](#assistant).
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

<sub>Phone screens (390×844) of the quick log and the barcode flow, from the same sample library.</sub>

| Quick log                                                                                  | Barcode: waiting for a scan                                                                             | Barcode: already in the library                                                                                              | Reading timer                                                                                            |
| ------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| <img src="docs/screenshots/mobile/quick-log.png" width="180" alt="Quick log on the phone"> | <img src="docs/screenshots/mobile/quick-log-add.png" width="180" alt="Barcode page waiting for a scan"> | <img src="docs/screenshots/mobile/quick-log-add-owned.png" width="180" alt="Barcode page for a book already in the library"> | <img src="docs/screenshots/mobile/quick-log-timer.png" width="180" alt="Quick log with a running timer"> |

| Command palette                                                                  | Assistant                                            |
| -------------------------------------------------------------------------------- | ---------------------------------------------------- |
| ![Command palette searching books](docs/screenshots/desktop/command-palette.png) | ![Assistant](docs/screenshots/desktop/assistant.png) |

## Architecture

[NativePHP](https://nativephp.com) bundles PHP and the Laravel app into an Electron shell. The shell owns the windows, the menu bar icon and the global shortcut; the UI is Inertia and React served by Laravel; the data is one SQLite file. Everything else is optional and talks to the app over HTTP.

```mermaid
flowchart LR
    subgraph mac["Your Mac"]
        subgraph shell["NativePHP shell (Electron)"]
            window["Main window"]
            menubar["Menu bar window and global shortcut"]
        end
        app["Laravel 13 + Inertia + React"]
        worker["Queue worker"]
        db[("SQLite: library, notes, chats, queue and cache")]
        ollama["Ollama (local model)"]
        searxng["SearXNG (optional)"]
        server["launchd PHP server on the Tailscale address"]
    end

    phone["iPhone: quick log, Shortcut, widget"]

    subgraph web["Public sources"]
        openlibrary["Open Library"]
        googlebooks["Google Books"]
        brasilapi["BrasilAPI"]
        estante["Estante Virtual (prices)"]
    end

    window --> app
    menubar --> app
    app --> db
    app -->|"dispatches assistant turns"| worker
    worker --> db
    worker -->|"chat and tool calls"| ollama
    worker -->|"web_search"| searxng
    app --> openlibrary
    app --> googlebooks
    app --> brasilapi
    app --> estante
    phone -->|"Tailscale"| server
    server --> db
```

More in [docs/architecture.md](docs/architecture.md).

Technical highlights:

- **One screen, two shells.** The quick log page runs both in the menu bar window and as an installable PWA on the phone: a `launchd` agent serves it over the tailnet against the desktop app's SQLite file and storage, and the page switches to touch-sized controls when it is not inside the native app.
- **Metadata lookup behind a single contract.** Each source implements [`MetadataProvider`](app/Services/BookLookup/MetadataProvider.php). [`BookLookupService`](app/Services/BookLookupService.php) asks Open Library first and lets BrasilAPI and Google Books fill gaps or act as fallbacks, caching the results, so a new source is one class. Editions from the publishers already in your library are listed and suggested first.
- **Explainable suggestions.** [`RecommendationService`](app/Services/RecommendationService.php) starts from your highly rated books and from what you want to read or buy, looks for other works by the same authors, reading further Open Library pages until it has twenty new ones, keeps at most three works by the same author, brings back at most one ignored suggestion per search, and ranks candidates by score ([`ScoredRanker`](app/Services/Recommendation/ScoredRanker.php)). Every suggestion carries the reason it was made, and searches are time-boxed and cached.
- **Thin controllers, rich services.** Business rules live in services, and presenters shape the props each Inertia page receives. Pages stay small: each composes components from a folder named after it, with state in `use-*` hooks and pure helpers in `lib/`.
- **i18n where the key is the source text.** Strings are written in Portuguese and translated in [`lang/en.json`](lang/en.json); the type check fails on a missing React key and a feature test fails on a missing PHP key.

## Assistant

The Assistant is a chat about your library. It answers from your books, notes, queue, shopping list and reading stats, and it can look up books you do not own, authors, prices and, when you set up web search, the web. The model runs on your Mac through [Ollama](https://ollama.com).

It answers general questions briefly and uses `web_search` for recent facts, news and anything it is not sure about. Answers about books, authors and prices must come from a tool, never from the model's memory. The data that leaves the machine is the search terms sent to Open Library, the ISBN sent to Estante Virtual for prices and, if you configure it, the question terms sent to your own SearXNG instance, which forwards them to the search engines it uses.

On a book page, **Ask the Assistant** opens a conversation about that book: the book is named in the prompt, so "this book" and "it" resolve, and every fact still comes from a tool. When a turn ends because it ran out of time or rounds, **Continue** resumes it without retyping the question ([details](docs/assistant-context.md)).

The Assistant never changes your data on its own. The only tool that writes, `propose_action`, creates a proposal card in the chat, and nothing happens until you confirm it. You can discard the proposal instead.

### Tools

Sixteen tools are registered in [`AppServiceProvider`](app/Providers/AppServiceProvider.php):

| Tool                | What it does                                                                                                                                                                    | Source                        |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------- |
| `search_library`    | Finds books you have by title, author, status, rating, pages or finish month and year                                                                                           | Your library                  |
| `get_queue`         | Lists the reading queue in order, with the total pages, the shortest and the longest book                                                                                       | Your library                  |
| `get_shopping_list` | Lists wanted books with estimated price, store and priority; bought ones are hidden unless asked                                                                                | Your library                  |
| `reading_stats`     | Totals, counts by status, average rating, most read authors and books finished in a year                                                                                        | Your library                  |
| `reading_timeline`  | Books finished, started and abandoned in a year or month, with totals                                                                                                           | Your library                  |
| `search_notes`      | Searches your notes by text, book, tag or kind                                                                                                                                  | Your library                  |
| `taste_profile`     | Your favorite genres and authors, highly rated authors, what you tend to abandon and your pace                                                                                  | Your library                  |
| `library_gaps`      | Authors with a single book, under-represented genres and the longest-waiting "want to read" books                                                                               | Your library                  |
| `related_to`        | Books in your library similar to a given one, by author, genre and publisher                                                                                                    | Your library                  |
| `compare_books`     | Compares two books of your library side by side                                                                                                                                 | Your library                  |
| `find_books`        | Searches Open Library for books you do not have, by author, free text and publisher                                                                                             | Open Library                  |
| `recommend_books`   | Picks new books from your reading taste and explains each one                                                                                                                   | Your library and Open Library |
| `lookup_author`     | Facts about an author from Open Library, and what you have by them                                                                                                              | Open Library and your library |
| `lookup_price`      | Lowest current price of a book at Estante Virtual                                                                                                                               | Estante Virtual               |
| `web_search`        | Searches the web for news, releases, awards and anything outside the library                                                                                                    | SearXNG (optional)            |
| `propose_action`    | Proposes one of eight changes: add to queue, add to shopping list, mark as want to read, save as suggestion, rate a book, change its status, add a note or set the reading goal | Proposes, you confirm         |

### How a turn runs

```mermaid
sequenceDiagram
    actor You
    participant Page as Assistant page
    participant App as Laravel
    participant Worker as Queue worker
    participant Agent as Agent loop
    participant Model as Ollama
    participant Tools as Tools

    You->>Page: Type a question
    Page->>App: POST message
    App->>App: Mark the turn as running
    App->>Worker: Dispatch RunAssistantTurn
    App-->>Page: Redirect to the conversation
    loop Every 400 ms while the turn runs
        Page->>App: GET turn
        App-->>Page: Tools run so far and the text written so far
    end
    Worker->>Agent: Run the turn
    loop At most 5 rounds, none starts after 45 s
        Agent->>Model: Conversation and tool definitions
        Model-->>Agent: Streamed text or tool calls
        Agent->>Tools: Run each call
        Tools-->>Agent: Results
    end
    Agent-->>Worker: Answer, or a time-out or failure outcome
    Worker->>App: Store the messages and mark the turn as done
    Page->>App: Reload messages
    opt The model called propose_action
        Page-->>You: Proposal card
        You->>Page: Confirm or discard
        Page->>App: POST confirm
        App->>App: Apply the change
    end
```

- Each message runs as a background job in the queue worker that NativePHP starts. The built-in PHP server handles one request at a time, so the page polls the progress every 400 ms and shows each tool as it runs and the answer as it is written.
- A turn starts no new round after 45 seconds and gets at most five rounds of model and tool calls. The last round has no tools, so the model answers with what it found. Repeating the exact calls of an earlier round also ends the search. If time runs out, the answer says so.
- If Ollama is not running or the model was not pulled, the page says so, and the rest of the app keeps working.
- Answers are in the interface language (Brazilian Portuguese or English), from the saved setting; the queue worker applies it before each turn.
- Conversations and their proposals are stored in the local SQLite database. Each answer lists the tools it used.

### Setup

```bash
brew install ollama
brew services start ollama
ollama pull qwen3.5:4b   # about 4 GB on disk, about 6 GB in memory
```

Web search (optional): run [SearXNG](https://docs.searxng.org) locally, enable the `json` format under `search.formats` in its `settings.yml`, and point the app to it with `SEARXNG_URL` (default `http://localhost:8888`, `SEARXNG_TIMEOUT=8` seconds).

The defaults are `OLLAMA_URL=http://localhost:11434`, `OLLAMA_CHAT_MODEL=qwen3.5:4b`, `OLLAMA_CHAT_TIMEOUT=60` (seconds per model request), `OLLAMA_CONTEXT_TOKENS=16384` and `OLLAMA_ANSWER_TOKENS=1024`, and they can be changed in `.env`. The context must hold the system prompt and the tool definitions: Ollama rejects every request when it does not. The app asks the model not to think (`think: false`), so pick a model that honors it: printed reasoning gets in the way of tool calls.

### Limitations

- New books come from Open Library editions in Portuguese with a Brazilian ISBN, so each one can be looked up and bought here. That is why a search by a foreign author can return only a few books.
- Prices come from Estante Virtual, which has no API and may block automated requests. When that happens, the Assistant says it could not check the price, without saying the book is unavailable.
- Web search needs a SearXNG instance; without one, the Assistant says it could not search.
- A 4B model still makes mistakes. Answers about your library come from the tools and are shown with the tools used; check them against the page when it matters.

`php artisan releia:evaluate-assistant` runs a fixed set of questions against the sample library and reports the tools used, the answers and the time taken. It needs Ollama running.

## Mobile

The quick log (`/quick-log`) is one page with two shells: the menu bar window on the Mac and an installable web app on the phone. A `launchd` agent serves it on the Mac's [Tailscale](https://tailscale.com) address only, against the same SQLite file and storage as the desktop app, so a session logged on either side shows up on both. The app has no login, so nothing outside your tailnet can reach it.

- **Quick log**: records the page you are on, optionally timed with a stopwatch, with touch-sized controls on the phone.
- **Barcode Shortcut**: the **+ Book** button runs an iOS Shortcut that scans a barcode and opens a confirmation page on the Mac. It looks the ISBN up in the same sources as the desktop app.
- **Setup command**: `php artisan releia:mobile-setup` fills in the `launchd` agent with your Tailscale address and paths, supports `--dry-run`, and prints the URL to open on the phone.
- **Lock screen widget**: a [Scriptable](https://scriptable.app) widget shows the running session with a live counter, or the last book read, the last seven days and the streak.

```mermaid
sequenceDiagram
    actor You
    participant Shortcut as iOS Shortcut releia-livro
    participant Mac as Confirmation page on the Mac
    participant Lookup as BookScanService
    participant Sources as Open Library, BrasilAPI, Google Books
    participant DB as SQLite

    You->>Shortcut: Tap + Book and scan the barcode
    Shortcut->>Mac: Open /quick-log/add?isbn=...
    Mac->>Lookup: Resolve the code
    alt Not a valid ISBN
        Mac-->>You: Notice, with a field to type the ISBN
    else Valid ISBN
        Lookup->>DB: Is it already in the library?
        alt Already owned
            Mac-->>You: Notice and a Read again button
        else Not owned
            Lookup->>Sources: Find the edition
            alt Found
                Mac-->>You: Book to confirm
                You->>Mac: Choose Want to read, Reading or I've read it
                Mac->>DB: Save the book
                Mac-->>You: Books added in this round and Scan the next one
            else No source knows the ISBN
                Mac-->>You: Short form with the basics
            end
        end
    end
```

Setup, the Shortcut recipe and the widget are in [docs/mobile-quick-log.md](docs/mobile-quick-log.md).

## Engineering

The standards are written in [CLAUDE.md](CLAUDE.md) and enforced by tooling:

- `.github/workflows/tests.yml` runs `composer ci:check` on every push to `main` and every pull request: `npm run check` (Vite+ lint and format), `npm run types:check` (`tsc`) and `composer test`, which runs Pint in check mode, PHPStan (level 7 with Larastan) and the Pest suite.
- `.github/workflows/pages.yml` also exports the golden pages, runs the demo tests and builds the web demo, and deploys it to GitHub Pages on each push to `main`.
- The Pest suite has 1,247 tests and 4,810 assertions (`php artisan test`, measured on this branch). It covers services, tools, presenters, controllers, migrations and the translation files.
- Missing English strings fail the type check (React) and `tests/Feature/LocaleTest.php` (PHP).
- Dependabot opens weekly updates for Composer, npm and GitHub Actions.

Decisions and trade-offs are in [docs/adr](docs/adr/README.md).

## Stack

| Layer     | Choice                                   |
| --------- | ---------------------------------------- |
| Backend   | Laravel 13, PHP 8.4                      |
| Desktop   | NativePHP Desktop 2 (Electron)           |
| Mobile    | PWA served over Tailscale                |
| Database  | SQLite                                   |
| Front end | Inertia 3, React 19, TypeScript          |
| Styling   | Tailwind CSS 4                           |
| Assistant | Ollama, optional SearXNG                 |
| Quality   | Pest, PHPStan, Pint, Vite+ lint/fmt, tsc |

## Install

Download the latest `.dmg` from [Releases](https://github.com/enzobreisc/releia/releases/latest) (Apple Silicon) and drag **releia** to Applications.

The app is not notarized by Apple, so macOS blocks the first launch. Open **System Settings → Privacy & Security** and click **Open Anyway**. If macOS reports that the app is damaged, remove the quarantine flag:

```bash
xattr -dr com.apple.quarantine /Applications/releia.app
```

To log sessions from your phone, follow [docs/mobile-quick-log.md](docs/mobile-quick-log.md).

### Google Books key (optional)

Without a key, Google Books shares a daily quota among everyone and often refuses requests; Open Library and BrasilAPI keep working. To use your own quota, create a [Books API key](https://developers.google.com/books/docs/v1/using#APIKey) and paste it on the Settings page. It is stored encrypted in the local database and is never part of the published app. In development, `GOOGLE_BOOKS_API_KEY` in `.env` also works.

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
| `composer ci:check`                       | What CI runs: `npm run check`, `npm run types:check` and `composer test`      |
| `npm run check`                           | front-end lint and formatting (also formats Markdown)                         |
| `npm run types:check`                     | TypeScript type check                                                         |
| `php artisan native:build mac`            | builds the `.app`, `.dmg` and `.zip`                                          |
| `npm run demo:test`                       | web demo tests against the golden pages (run `bash demo/export/run.sh` first) |
| `npm run demo:build`                      | builds the web demo into `dist-demo/`                                         |
| `php artisan releia:suggestions`          | searches new suggestions                                                      |
| `php artisan releia:lookup "…"`           | searches book metadata without saving it                                      |
| `php artisan releia:fill-shopping-prices` | looks up prices for the shopping list                                         |
| `php artisan releia:evaluate-assistant`   | runs the fixed assistant questions against the sample library                 |
| `php artisan releia:mobile-setup`         | writes the phone quick log `launchd` agent with your Tailscale address        |
| `composer arch`                           | runs only the architecture tests                                              |

### Project structure

```
app/
  Enums/                ReadingStatus, BookSource, Locale…
  Http/Controllers/     one thin controller per screen
  Http/Presenters/      shape the props sent to each Inertia page
  Http/Requests/        validation, one Form Request per action
  Jobs/                 RunAssistantTurn
  Models/               Book, Reading, ReadingSession, Note…
  Native/               menu bar window and global shortcut
  Services/             domain logic: lookup, readings, stats, suggestions…
    Ai/Chat/            the Assistant: agent loop, model, prompt and tools
    BookLookup/         metadata providers (Open Library, Google Books, BrasilAPI)
    PriceLookup/        shopping list prices (Estante Virtual)
    Recommendation/     suggestion search and ranking
    WebSearch/          the web search engine contract and its SearXNG implementation
  Console/Commands/     releia:suggestions, releia:lookup, releia:evaluate-assistant…
resources/js/
  pages/                one Inertia page per screen, kept thin
  components/           shared UI, plus one folder per page (book/, stats/…)
  hooks/                state and side effects extracted from components
  lib/                  pure helpers: formatting, dates, routes, i18n
lang/en.json            English translations
demo/                   web demo: sample data, golden pages, browser shell
docs/                   architecture, decision records and mobile setup
tests/Feature/          behavior tests per feature
```

## Documentation

- [Architecture](docs/architecture.md): layers, the page-props contract, the two-shell quick log, the agent loop and the demo.
- [Decision records](docs/adr/README.md): why the app is built this way, and what it costs.
- [Mobile quick log](docs/mobile-quick-log.md): Tailscale setup, the barcode Shortcut and the widget.
- [Command palette](docs/command-palette.md), [Assistant context](docs/assistant-context.md), [Reading sessions](docs/reading-sessions.md) and [Testing](docs/testing.md).
- [Web demo](demo/README.md): export, golden pages and tests.
- [Portfolio notes](docs/PORTFOLIO.md): what would make the project stronger, and how to present it.
- [Contributing](CONTRIBUTING.md), [Changelog](CHANGELOG.md) and [Security policy](SECURITY.md).

## License

[MIT](LICENSE)
