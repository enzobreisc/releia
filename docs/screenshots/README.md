# Screenshots

Every image here is a capture of the real app (not the web demo) running against the
sample library, in the dark theme, with the English UI. No data from a real Releia
database is involved.

## How they are produced

`regenerate.sh` does everything in one go:

1. Creates a throwaway SQLite file, migrates it and runs `php artisan db:seed --class=DemoSeeder`
   (12 books, fixed data, no randomness).
2. Runs `fixtures.php` on top of the seed, so the screens that would otherwise be empty have
   content: reader name and bio, 3 pinned books, the queue, 2 shopping items, 3 suggestions,
   the English locale, and the ISBN `9780132350884` on _Clean Code_ (for the "you already have
   this book" screen).
3. Serves the app with `php artisan serve` on `127.0.0.1:8765`.
4. Runs `capture.mjs`, which drives headless Google Chrome through the Chrome DevTools Protocol
   (reusing `demo/capture/browser.mjs`) and writes the PNGs.
5. Stops the server and deletes the temporary database.

```bash
npm run build                      # the capture uses the built assets
bash docs/screenshots/regenerate.sh
```

Requirements: PHP, Node 22+ (global `WebSocket`/`fetch`), Google Chrome (set `CHROME_PATH`
if it is not in `/Applications`) and network access only for the "unknown barcode" screen
(the lookup finds nothing for that ISBN; offline it lands on the same screen).

| Viewport | Size                       | Scale | Output     |
| -------- | -------------------------- | ----- | ---------- |
| Desktop  | 1440 × 900                 | 1×    | 1440 × 900 |
| Phone    | 390 × 844, touch emulation | 2×    | 780 × 1688 |

## Images

### Desktop (`desktop/`)

| File                  | Shows                                                       |
| --------------------- | ----------------------------------------------------------- |
| `home.png`            | Home: the books being read, goal, pace and the year heatmap |
| `command-palette.png` | Command palette (⌘P) opened over Home                       |
| `library.png`         | Library, cover grid                                         |
| `bookcase.png`        | Library, bookcase view (spines on shelves)                  |
| `book.png`            | Book page (_Torto Arado_): dates, pace, reviews and notes   |
| `stats.png`           | Statistics                                                  |
| `wrapped.png`         | Wrapped, the year in review                                 |
| `profile.png`         | Profile with pinned books and the year bookcase             |
| `queue.png`           | Reading queue                                               |
| `shopping.png`        | Shopping list                                               |
| `suggestions.png`     | Suggestions                                                 |
| `assistant.png`       | Assistant empty state with the starter questions            |

### Phone (`mobile/`)

| File                        | Shows                                                                   |
| --------------------------- | ----------------------------------------------------------------------- |
| `quick-log.png`             | Quick log, idle                                                         |
| `quick-log-timer.png`       | Quick log with a running reading timer (about 14 minutes in)            |
| `quick-log-add.png`         | Add a book by barcode, waiting for a scan                               |
| `quick-log-add-owned.png`   | Barcode of a book already in the library ("you already have this book") |
| `quick-log-add-unknown.png` | Barcode that no source knows, with the manual form                      |
| `library.png`               | Library at phone width                                                  |

The "found" barcode state (a book resolved by the online lookup) is not captured: it shows
metadata from an external source, not from the sample library.

### README images (top level)

`home.png`, `library.png`, `bookcase.png`, `book.png`, `stats.png`, `wrapped.png` and
`profile.png` are copies of the files of the same name in `desktop/`, kept at the same path
and 1440 × 900 size the READMEs link to.
