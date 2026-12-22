# Changelog

All notable changes to Releia are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses MAJOR.MINOR.PATCH version numbers. Dates are those of the git tags; versions without a tag use the date of their version-bump commit.

Releases before 1.0.0 were working versions of a personal app. Versions 0.1.0 and 0.3.0 have no tag or version-bump commit. Minor and patch numbers are not strictly tied to the kind of change: some features shipped as patch releases.

## [Unreleased]

### Added

- Assistant: a `web_search` tool backed by a local SearXNG instance behind a `WebSearchEngine` contract. General questions are now answered briefly instead of refused, and recent facts go through the web.
- Quick log: add a book from the phone by scanning its barcode with an iOS Shortcut that opens a confirmation page on the Mac. The page confirms a found book with a status, reports a book already in the library with a **Read again** button, asks for the basics when no source knows the code, and lists the books added in the round.
- Reading sessions: a session can start below the logged page and is saved as a **reread** that does not move the book; stepping back on the live page moves the start down. Each session now keeps its start and end time.
- Reading sessions: when a session runs past three hours or implies more than 150 pages an hour, finishing asks for the minutes and the pages actually read before saving. Pages read, not the page range, feed the statistics, the daily goal and the pace.

### Fixed

- Demo export: the seed script called the demo seeder without its dependency and failed before dumping any page.

## [1.3.1] - 2026-12-15

### Fixed

- Assistant: a turn that used all its rounds, or repeated a search, ended without an answer and dropped what it had found. The model is now asked once more without tools.

## [1.3.0] - 2026-12-15

### Added

- Assistant: tools `taste_profile`, `reading_timeline`, `library_gaps`, `compare_books`, `related_to` and `recommend_books`.
- Assistant: proposals to rate a book, change its reading status, add a note and set the reading goal, carried by a payload on each proposal.
- Assistant: book cards under answers, starter questions on an empty conversation, and an optional two-pass mode that writes the final answer without tools.
- Assistant: the answer streams while it is written, and the page shows it as it arrives.
- Assistant: `php artisan releia:evaluate-assistant` runs a fixed set of questions against the sample library and measures tools, answers and time.
- Assistant: answers to "shortest book" and "how long did it take me to read" questions.
- Web demo: mirrors the book cards, recently added books and the profile year goal.
- Settings are saved from a single sticky bar.

### Changed

- Assistant: `qwen3.5:4b` is the default model, and the context is sized for the tool definitions.
- Assistant: model failures, such as a context overflow, are reported as their own outcome instead of "server unreachable".
- Suggestions: actions moved into the text column and **Quero ler** is promoted.
- Library cards show the queue position, the home pace row shows goal progress, the profile shows the yearly goal and empty pin slots, and finished books show rating and read stats in the book header.
- Add book lists recently added books and has a simpler search form.

## [1.2.1] - 2026-12-15

### Fixed

- Assistant: `find_books` filters by publisher and says when a list may be incomplete.
- Assistant: the composer stays pinned to the bottom and the conversations rail is slimmer.

## [1.2.0] - 2026-12-15

### Added

- **Assistant**: a chat about the library backed by a local Ollama model. It calls tools over the library, Open Library and Estante Virtual, and writes only through proposals that the user confirms. Conversations and proposals are stored locally.
- Web demo: the Assistant is mirrored.

### Changed

- The suggestions request field is replaced by the Assistant.

## [1.1.5] - 2026-12-13

### Fixed

- A lying spine photo turns counter-clockwise at its real size.

## [1.1.4] - 2026-12-13

### Changed

- Spine scanning: mark the four corners of a spine instead of framing it with a zoom.

## [1.1.3] - 2026-12-13

### Changed

- Spine photos remember their aspect ratio, the crop frame resizes freely, and spines are sized by the photo.

## [1.1.2] - 2026-12-13

### Changed

- Spine scanning: frame the photo with a zoom.

## [1.1.1] - 2026-12-13

### Added

- iPhone HEIC photos are converted before cropping.

## [1.1.0] - 2026-12-13

### Added

- Free bookcase shelves: create, rename and remove shelves, drag books anywhere, and keep unshelved books in a tray.
- Spine photos: scan a spine from a photo of the shelf and show it on the bookcase.
- Web demo: mirrors free shelves, with named shelves in the sample library.

### Changed

- Free shelves replace the grouped shelves.

## [1.0.0] - 2026-12-06

### Added

- Log the current page directly in the quick log.
- The profile shows the reader, and settings have their own page.
- On phones, the quick log sits in the tab bar and the rest is listed under **Mais**.

### Changed

- The screens follow the design system: one type scale and label style, corner radii from the kit scale, one back trail and header line, shared pills and status icons, and one verb per action across the copy.
- Typographic covers are toned by title and show the author, and dialogs with several fields edit in one centered dialog.

### Fixed

- Dialogs ask before closing with unsaved input, the first yearly goal can be saved with the default value, a pending library search is cancelled when filters change, and server messages group thousands.
- A reread is reported only once it has started, abandoned books count only the pages read in a month, and pale covers get a spine color.

## [0.22.0] - 2026-12-05

### Changed

- Redesigned statistics, Wrapped and profile.

## [0.21.0] - 2026-12-05

### Changed

- Redesigned queue and shopping list, and the suggestions request goes first in a single column.

## [0.20.0] - 2026-12-05

### Added

- Authors summarize what was read of each one.

### Changed

- The timeline is vertical with year and month zoom.

## [0.19.0] - 2026-12-05

### Added

- Add a book from a single page.
- A spine color is read from each cover.

### Changed

- Redesigned covers view, bookcase and book page.

## [0.18.0] - 2026-12-05

### Added

- Log pages from the home page, which also shows the year.

### Changed

- Add book moved to the top of the sidebar.

## [0.17.0] - 2026-12-04

### Added

- A type scale, button sizes, chips and a shared dialog footer; edits go through one dialog look.

## [0.16.0] - 2026-11-27

### Added

- **Web demo** published on GitHub Pages: the real React pages run in the browser against a sample library, with presenters ported to TypeScript and checked against golden pages exported from the PHP app.
- Phone layout below the `md` breakpoint.
- Suggestions can be requested in writing, with a local model.

### Removed

- The experimental local AI ordering of suggestions.

### Fixed

- A suggestion search can reach twenty new books and keeps pending books when a request has a page limit.
- A cold model load no longer shows as "Ollama not running".

## [0.15.2] - 2026-11-26

### Fixed

- The suggested edition is offered first, and every page of the editions of a work is read.

## [0.15.1] - 2026-11-26

### Fixed

- A suggestion search stops when Open Library is unavailable, and suggestions show the cover of the suggested edition.

## [0.15.0] - 2026-11-26

### Added

- Editions from the publishers you own are preferred.

### Fixed

- Suggestions search only by author and drop near duplicates, bring back one ignored suggestion per search, and author searches ask only for works in Portuguese.

## [0.14.1] - 2026-11-26

### Fixed

- Suggestions bring back at most two ignored ones, read further pages of the author searches and stop searching the romance subject for novels.

## [0.14.0] - 2026-11-26

### Added

- Save a Google Books key in the app, stored encrypted.

## [0.13.0] - 2026-11-25

### Added

- Suggestions search the authors you want to read.
- Experimental ordering of suggestions by similarity, with local Ollama embeddings (removed in 0.16.0).

### Fixed

- Authors listed surname first are recognized as duplicates.
- Local data and the API key stay out of the packaged app.

## [0.12.1] - 2026-11-15

### Added

- Books can lie down in piles on the bookcase shelves.

## [0.12.0] - 2026-11-15

### Added

- The bookcase is organized into named shelves, with a setup wizard.

## [0.11.0] - 2026-11-14

### Changed

- The bookcase replaces the shelves view and sorts by author and series.

## [0.10.0] - 2026-11-07

### Added

- Suggestions can be searched by author, title or subject.
- Home lists eight finished books in a scrolling row.

## [0.9.0] - 2026-11-07

### Added

- Home shows the day, the open session and the next book.

## [0.8.0] - 2026-11-07

### Added

- The timeline shows the exact dates of each reading.

## [0.7.0] - 2026-11-07

### Added

- An optional daily page goal.
- The live session offers to finish the book on its last page.

## [0.6.0] - 2026-11-06

### Added

- A full-screen live reading session.

## [0.5.1] - 2026-11-03

### Fixed

- Titles match across sources ignoring articles.

## [0.5.0] - 2026-11-03

### Added

- Finished books can join the queue as a reread.

### Fixed

- An author whose name differs only by accents is reused.

## [0.4.0] - 2026-11-03

### Added

- The quick log installs on the phone home screen as a web app and has touch-sized controls.
- The quick log exposes its timer state for a lock screen widget, with a Scriptable script and a link to refresh it.
- Shopping list: mark items to buy now, buy or delete in bulk, and organize the list into buy now, wishlist and bought.
- MIT license.

### Fixed

- Page jump buttons accumulate, **Close** dismisses the saved session summary, and the last book read comes first among readings in progress.

## [0.2.0] - 2026-10-23

First tagged release.

### Added

- Catalog: add books by ISBN or title with Open Library, Google Books and BrasilAPI lookups, edition picker, covers, genres and Amazon cover links.
- Reading log: sessions, progress, streak, yearly forecast, rereads, finish, abandon and reopen, with undo toasts.
- Notes with tags and Markdown, queue and shopping list, with prices and purchase flow.
- Suggestions from Open Library, ranked by score, each with its reason.
- Statistics with a reading heat map, profile with pinned books, and Wrapped with PNG export.
- Authors with photos and reading stats, a timeline of readings by year, and custom bookshelves.
- Menu bar quick log with a global shortcut and a timer.
- Interface in Portuguese and English, with dates, numbers and money by language.
- Night theme.
- NativePHP desktop shell, and CI with Pint, PHPStan, Pest and the front-end checks.

[Unreleased]: https://github.com/enzobreisc/releia/compare/v1.3.1...HEAD
[1.3.1]: https://github.com/enzobreisc/releia/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/enzobreisc/releia/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/enzobreisc/releia/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/enzobreisc/releia/compare/v1.1.5...v1.2.0
[1.1.5]: https://github.com/enzobreisc/releia/compare/2ff91e5...v1.1.5
[1.1.4]: https://github.com/enzobreisc/releia/compare/282b154...2ff91e5
[1.1.3]: https://github.com/enzobreisc/releia/compare/db059b8...282b154
[1.1.2]: https://github.com/enzobreisc/releia/compare/554789b...db059b8
[1.1.1]: https://github.com/enzobreisc/releia/compare/65af509...554789b
[1.1.0]: https://github.com/enzobreisc/releia/compare/v1.0.0...65af509
[1.0.0]: https://github.com/enzobreisc/releia/compare/v0.22.0...v1.0.0
[0.22.0]: https://github.com/enzobreisc/releia/compare/v0.21.0...v0.22.0
[0.21.0]: https://github.com/enzobreisc/releia/compare/v0.20.0...v0.21.0
[0.20.0]: https://github.com/enzobreisc/releia/compare/v0.19.0...v0.20.0
[0.19.0]: https://github.com/enzobreisc/releia/compare/v0.18.0...v0.19.0
[0.18.0]: https://github.com/enzobreisc/releia/compare/v0.17.0...v0.18.0
[0.17.0]: https://github.com/enzobreisc/releia/compare/v0.16.0...v0.17.0
[0.16.0]: https://github.com/enzobreisc/releia/compare/v0.15.2...v0.16.0
[0.15.2]: https://github.com/enzobreisc/releia/compare/v0.15.1...v0.15.2
[0.15.1]: https://github.com/enzobreisc/releia/compare/v0.15.0...v0.15.1
[0.15.0]: https://github.com/enzobreisc/releia/compare/v0.14.1...v0.15.0
[0.14.1]: https://github.com/enzobreisc/releia/compare/v0.14.0...v0.14.1
[0.14.0]: https://github.com/enzobreisc/releia/compare/v0.13.0...v0.14.0
[0.13.0]: https://github.com/enzobreisc/releia/compare/v0.12.1...v0.13.0
[0.12.1]: https://github.com/enzobreisc/releia/compare/v0.12.0...v0.12.1
[0.12.0]: https://github.com/enzobreisc/releia/compare/v0.11.0...v0.12.0
[0.11.0]: https://github.com/enzobreisc/releia/compare/v0.10.0...v0.11.0
[0.10.0]: https://github.com/enzobreisc/releia/compare/v0.9.0...v0.10.0
[0.9.0]: https://github.com/enzobreisc/releia/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/enzobreisc/releia/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/enzobreisc/releia/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/enzobreisc/releia/compare/v0.5.1...v0.6.0
[0.5.1]: https://github.com/enzobreisc/releia/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/enzobreisc/releia/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/enzobreisc/releia/compare/v0.2.0...v0.4.0
[0.2.0]: https://github.com/enzobreisc/releia/releases/tag/v0.2.0
