# Architecture

Releia is a Laravel 13 application packaged as a macOS app with [NativePHP](https://nativephp.com). The UI is Inertia 3 and React 19, the data is one SQLite file, and the optional pieces (a local language model, a search engine, a phone) talk to the app over HTTP.

This document describes how the code is organised and why. The decisions behind it are in the [decision records](adr/README.md).

## System view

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

The shell is [`NativeAppServiceProvider`](../app/Providers/NativeAppServiceProvider.php) (the main window) and [`QuickLog`](../app/Native/QuickLog.php) (the menu bar window and the global shortcut). NativePHP also starts the queue worker declared in [`config/nativephp.php`](../config/nativephp.php). The queue and the cache default to the database driver (`.env.example`), so no extra service is needed besides the worker.

## Layers

A request goes through the same layers everywhere:

| Layer       | Folder                     | Responsibility                                                                                               |
| ----------- | -------------------------- | ------------------------------------------------------------------------------------------------------------ |
| Routes      | `routes/web.php`           | One group per domain. Wayfinder generates typed route helpers for the React side.                            |
| Requests    | `app/Http/Requests`        | Validation, one Form Request per action. Limits live in `InputLimits`.                                       |
| Controllers | `app/Http/Controllers`     | One thin controller per screen: validate, call a service, return an Inertia page or a redirect.              |
| Services    | `app/Services`             | Business rules: lookup, readings, stats, suggestions, the assistant. Controllers never hold rules.           |
| Presenters  | `app/Http/Presenters`      | Turn models into the arrays a page receives. The only place that knows both the model and the page shape.    |
| Models      | `app/Models`               | Persistence, relations and scopes.                                                                           |
| Support     | `app/Support`              | Small pure helpers with no framework state: `Isbn`, `Money`, `Ordinal`, `DateLabel`, `StatsPeriod`, `Toast`. |
| Native      | `app/Native`, `app/Events` | Code that only runs inside the desktop shell: the menu bar window, the global shortcut and its event.        |
| Front end   | `resources/js`             | Pages compose components; state sits in `use-*` hooks; pure helpers sit in `lib/`.                           |

The app has no authentication: it is a single-user local app. The only network boundary is described in [SECURITY.md](../SECURITY.md).

## The page-props contract

A page is a React component whose props are exactly what its presenter returns. The contract has three parts:

1. **The controller** calls a presenter and passes the result to `Inertia::render('page-name', [...])`.
2. **The presenter** (for example [`BookPresenter`](../app/Http/Presenters/BookPresenter.php), [`QueuePresenter`](../app/Http/Presenters/QueuePresenter.php), [`ChatPresenter`](../app/Http/Presenters/ChatPresenter.php)) returns plain arrays. Keys are snake_case (deferred props such as `modelAvailability` are the exception), money is in cents, dates are mostly ISO strings and enums are their string values. Display formatting is mostly left to React, through the language the user chose; the exceptions are labels built on the server, such as the assistant's tool labels and short dates (`DateLabel`), which go through `__()` and the support helpers.
3. **The page** reads those props through the types in `resources/js/types`.

[`HandleInertiaRequests`](../app/Http/Middleware/HandleInertiaRequests.php) adds the props every page gets: `locale`, `language_tag`, `native` (whether the page is inside the desktop shell), the sidebar `counts`, the current `toast`, the `reading_now` card and `has_live_session`. Slow data uses `Inertia::defer`, as the assistant page does for the model availability check.

Because the page is a function of its props, a presenter change is a contract change. That is what lets the web demo reuse the React pages unchanged (see [The web demo](#the-web-demo)).

## Quick log: one page, two shells

`/quick-log` is a single Inertia page ([`QuickLogController`](../app/Http/Controllers/QuickLogController.php)) that runs in two places:

- **The menu bar window** of the desktop app, opened by the global shortcut (`CmdOrCtrl+Shift+L` by default, configurable in settings). The shortcut arrives from Electron as an HTTP call to `_native/api/events`, so [`AppServiceProvider`](../app/Providers/AppServiceProvider.php) registers its listener on every request.
- **A home-screen web app on the phone**, served by a `launchd` agent that runs `php artisan serve` bound to the Mac's Tailscale address. The agent points `DB_DATABASE` and `LARAVEL_STORAGE_PATH` at the files the desktop app uses, so there is one database, not two ([plist](com.releia.quicklog.plist)).

The page tells the shells apart with the shared `native` prop. Inside the desktop app it shows the compact window; elsewhere it switches to touch-sized controls and the phone-only actions (add a book by barcode, refresh the widget).

The running timer is state, not UI: [`ReadingTimer`](../app/Services/ReadingTimer.php) stores it, and `GET /quick-log/timer` exposes it as JSON so the lock screen widget can read it. The barcode flow is `GET /quick-log/add?isbn=`, which [`BookScanService`](../app/Services/BookScanService.php) resolves to one of five outcomes (`waiting`, `invalid`, `owned`, `found`, `unknown`); the page renders the matching state. Setup is in [mobile-quick-log.md](mobile-quick-log.md).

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

## Metadata providers

Book data comes from three public sources behind one contract:

```php
interface MetadataProvider
{
    public function findByIsbn(string $isbn13): ?BookCandidate;

    /** @return list<BookCandidate> */
    public function search(string $query, ?string $publisher = null): array;
}
```

[`OpenLibraryProvider`](../app/Services/BookLookup/OpenLibraryProvider.php), [`GoogleBooksProvider`](../app/Services/BookLookup/GoogleBooksProvider.php) and [`BrasilApiProvider`](../app/Services/BookLookup/BrasilApiProvider.php) implement it. [`BookLookupService`](../app/Services/BookLookupService.php) decides the order:

- Open Library is asked first.
- An ISBN looks up one exact edition; any other text is a title search. If the publisher hint finds nothing, the search runs again without it.
- When a search returns fewer than five results, Google Books tops them up. BrasilAPI covers Brazilian ISBNs.
- Results are cached for 30 days, and editions are listed with Brazilian ones first, then the publishers already in the library, then those with a cover, then the most recent.

Providers return [`BookCandidate`](../app/Services/BookLookup/BookCandidate.php) value objects, so the rest of the app never sees a provider's JSON. Price lookup (Estante Virtual) and author photos (Open Library, Wikipedia) follow the same shape in their own folders, and the web search engine for the assistant is a contract too ([`WebSearchEngine`](../app/Services/WebSearch/WebSearchEngine.php)).

## The assistant

The assistant is a local chat model with tools. The code is under `app/Services/Ai/Chat`.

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

### Request path

1. [`AssistantController`](../app/Http/Controllers/AssistantController.php) marks the turn as running in [`AssistantTurnTracker`](../app/Services/Ai/Chat/AssistantTurnTracker.php) (a cache entry) and dispatches [`RunAssistantTurn`](../app/Jobs/RunAssistantTurn.php). It returns at once, and a second message is refused while a turn is running.
2. The job runs in the queue worker. The built-in PHP server handles one request at a time, so a long model call in the request would freeze the whole app.
3. [`AssistantChat`](../app/Services/Ai/Chat/AssistantChat.php) stores the user message, hands the history to [`ChatAgent`](../app/Services/Ai/Chat/ChatAgent.php) and stores what the agent produced (tool calls, tool results and the answer).
4. While the agent runs, [`TrackedProgress`](../app/Services/Ai/Chat/TrackedProgress.php) writes each tool name and the streamed text so far into the tracker.
5. The page polls `GET /assistant/{conversation}/turn` every 400 ms ([`use-assistant-turn.ts`](../resources/js/hooks/use-assistant-turn.ts)). When the turn is done it reloads the messages.

If a worker dies mid-turn, the tracker treats a turn older than 180 seconds as failed, so the page never waits forever.

### The agent loop and its limits

[`ChatAgent::reply`](../app/Services/Ai/Chat/ChatAgent.php) calls the model, runs the tool calls it asks for, and repeats. Its limits are explicit:

| Limit                       | Value                | Where                                                                                   |
| --------------------------- | -------------------- | --------------------------------------------------------------------------------------- |
| Rounds per turn             | 5                    | `ChatAgent::MAX_ROUNDS`; the last round is sent without tools so the model must answer. |
| No new round after          | 45 s                 | `ChatTimeBudget::AGENT_SECONDS`                                                         |
| One model request           | 60 s                 | `OLLAMA_CHAT_TIMEOUT`                                                                   |
| Slowest tool (price lookup) | 15 s                 | `ChatTimeBudget::TOOL_SECONDS`                                                          |
| Worst case of a turn        | 45 + 60 + 15 = 120 s | Documented in `ChatTimeBudget`                                                          |
| Job timeout                 | 130 s                | `ChatTimeBudget::JOB_SECONDS`                                                           |
| Queue worker timeout        | 140 s                | `ChatTimeBudget::WORKER_SECONDS`, used by `config/nativephp.php`                        |
| Queue `retry_after`         | 150 s                | `ChatTimeBudget::RETRY_AFTER_SECONDS`, used by `config/queue.php`                       |

Each limit sits above the worst case of the one inside it, so a turn that ends on time is never killed by its own job timeout. Two more guards:

- If every call in a round repeats a call already made, the agent stops searching and answers without tools. A partial repeat still runs.
- The history sent to the model is trimmed by [`ConversationWindow`](../app/Services/Ai/Chat/ConversationWindow.php) to fit `OLLAMA_CONTEXT_TOKENS`, after reserving room for the system prompt and the tool definitions ([`ChatModelLimits`](../app/Services/Ai/Chat/ChatModelLimits.php)).

The agent returns an [`AgentOutcome`](../app/Services/Ai/Chat/AgentOutcome.php): answered, timed out, model unavailable, request failed or no answer. The pending proposals of a turn that did not answer are deleted.

### Tools and the human in the loop

Tools implement [`ChatTool`](../app/Services/Ai/Chat/Tools/ChatTool.php): `definition()` (name, description, JSON schema) and `run()`, which returns an array the registry encodes as JSON for the model. [`ToolRegistry`](../app/Services/Ai/Chat/Tools/ToolRegistry.php) holds the sixteen tools registered in `AppServiceProvider` and runs a call by name; an unknown tool or an exception becomes an `error` result, so the model can recover.

Fifteen tools only read. The sixteenth, [`propose_action`](../app/Services/Ai/Chat/Tools/ProposeActionTool.php), writes a [`ChatProposal`](../app/Models/ChatProposal.php) row of one of eight [`ProposalKind`](../app/Enums/ProposalKind.php)s, checked against the book's reading status. The proposal is shown as a card. [`AssistantProposalController`](../app/Http/Controllers/AssistantProposalController.php) applies it only after the user confirms. No tool changes the library by itself.

The system prompt ([`ChatSystemPrompt`](../app/Services/Ai/Chat/ChatSystemPrompt.php)) is in Portuguese and built per turn with the date and the answer language. Its policy: answer from tools, never from memory, for anything about books, authors or prices; answer general questions briefly; use `web_search` for recent facts and anything uncertain.

The model client is [`OllamaChatModel`](../app/Services/Ai/Chat/OllamaChatModel.php), bound to the [`ChatModel`](../app/Services/Ai/Chat/ChatModel.php) interface. It streams (`stream: true`), turns thinking off (`think: false`) and sets `num_ctx` and `num_predict` from the limits.

### Evaluation

[`php artisan releia:evaluate-assistant`](../app/Console/Commands/EvaluateAssistant.php) runs a fixed list of questions ([`EvaluationCases`](../app/Services/Ai/Chat/Evaluation/EvaluationCases.php)) against the sample library in a throwaway database and reports the tools called, the answers and the time. It is how a model or prompt change is compared with the previous one. It needs Ollama running, so it is not part of the test suite; the suite fakes the model.

## Internationalization

The supported languages are Brazilian Portuguese (the source language) and English.

- The key of a translation is the Portuguese text itself: `__('Quero ler')` in PHP, `t('Quero ler')` from `useTranslation()` in React. [`lang/en.json`](../lang/en.json) maps it to English, with `:name` placeholders on both sides. Portuguese needs no file because the key is already the text.
- The language is stored in `settings` (`locale`) and applied by the [`SetLocale`](../app/Http/Middleware/SetLocale.php) middleware. The queue worker applies it before each assistant turn, because a job has no request.
- Dates, ordinals and money never use a hard-coded locale: PHP goes through `DateLabel`, `Ordinal` and `Money`, React through `useTranslation()`.
- A missing key fails fast. `npm run types:check` fails on a missing React key, and `tests/Feature/LocaleTest.php` fails on a missing PHP key.

## The web demo

The demo is the real React UI running in the browser with no server, against a fixed sample library. It exists so a reader can try the app without installing it.

- **Same pages.** The demo imports the pages from `resources/js`. What it replaces is the backend: [`demo/src`](../demo/src) reimplements the controllers' behavior in TypeScript, with the presenters ported one to one (`demo/src/presenters`), and keeps the library in the browser's local storage.
- **Golden pages.** `bash demo/export/run.sh` seeds a throwaway SQLite database with the sample library, renders every page through the real PHP app as Inertia JSON, and writes the result to `demo/golden/pt-BR` and `demo/golden/en`. The export is deterministic: the clock, Faker and the Inertia version are pinned.
- **Tests.** `npm run demo:test` renders each page from the TypeScript presenters and compares it with the golden page; a second suite replays recorded scenarios (add, read, shop, undo) step by step. A presenter that drifts from the PHP one fails the test.
- **CI.** [`pages.yml`](../.github/workflows/pages.yml) exports, tests, builds and, on `main`, deploys to GitHub Pages.

The cost of this design is that a change to page props, routes or presenters is made twice, in PHP and in the demo. The golden tests are what keep the second copy honest. See [demo/README.md](../demo/README.md) and [ADR 6](adr/0006-web-demo-by-porting-presenters.md).

## Where to look first

| If you want to…                     | Start at                                                                                                        |
| ----------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| Follow a page from route to screen  | `routes/web.php`, then the controller, its presenter and `resources/js/pages`                                   |
| See how a book is added             | `StoreBookRequest`, `LibraryService`, `BookLookupService`                                                       |
| See how a reading session is logged | `ReadingSessionController`, `ReadingService`, `ReadingTimer`                                                    |
| Add a book metadata source          | Implement `MetadataProvider` and wire it in `BookLookupService`                                                 |
| Add an assistant tool               | Implement `ChatTool`, register it in `AppServiceProvider`, add a `ChatTool…Test` and a label in `ChatPresenter` |
| Change how the assistant behaves    | `ChatSystemPrompt`, then run `releia:evaluate-assistant` before and after                                       |
