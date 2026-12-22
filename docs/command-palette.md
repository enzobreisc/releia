# Command palette

`⌘P` opens "Ir para" (Go to). It jumps between screens and searches the library as you type.

## Keys

| Key                | Action                                                                    |
| ------------------ | ------------------------------------------------------------------------- |
| `⌘P`               | Open the palette                                                          |
| Type 2+ characters | Matching screens stay first, then a "Livros" group and an "Autores" group |
| `↓` / `↑`          | Move through every group, screens, books and authors                      |
| `Enter`            | Open the selected screen, book or author                                  |
| `Esc`              | Close                                                                     |

With an empty query the palette lists every screen.

## How the search works

- `GET /search?q=...` returns `{ books, authors }`: at most 6 books and 4 authors, empty for queries under 2 characters or longer than 100.
- Matching is the library page's: every word must appear in the title, subtitle, authors or ISBN, ignoring accents and case (`Book::matchingSearch`). Authors are matched by name the same way and only when they have books.
- The palette waits 200 ms after the last keystroke, aborts the previous request when the text changes, and only shows an answer for the text currently typed, so results never appear out of order.
- The web demo answers the same route from `demo/src/routes/search.ts`.

## Accessibility

The input is a `combobox` that points at the active `option` of a `listbox` through `aria-activedescendant`. Groups are labelled, and a polite live region announces "Buscando…", "Nada encontrado" or the result count.
