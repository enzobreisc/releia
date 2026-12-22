# 0003. Translate with the Portuguese text as the key

- Status: Accepted
- Date: 2026-10-21 (`32d8ba1` adds the language setting and middleware; `13d7096` translates the interface)

## Context

The app was written in Portuguese for a Brazilian reader, and then needed an English interface for the portfolio. Dotted keys such as `library.empty.title` give two problems: every string needs an invented name, and a missing translation shows the key. Strings also appear on both sides, in PHP (notices, validation) and in React.

## Decision

The translation key is the Portuguese text itself. PHP uses `__('Quero ler')`, React uses `t('Quero ler')` from `useTranslation()`, and [`lang/en.json`](../../lang/en.json) maps the Portuguese text to English. Placeholders are `:name` on both sides. Portuguese is the source language and needs no file. The language is stored in `settings` and applied by the `SetLocale` middleware. Dates, ordinals and money go through `DateLabel`, `Ordinal`, `Money` and `useTranslation()`, never a hard-coded locale.

Missing keys fail the build: `npm run types:check` fails on a missing React key, and `tests/Feature/LocaleTest.php` fails on a missing PHP key.

## Consequences

- No key naming, and a missing English string still shows readable Portuguese, not a key.
- Reading the code shows the copy.
- Changing a Portuguese string changes its key, so the English entry must change with it. Fixing a typo in Portuguese is therefore a two-file edit.
- The same Portuguese text always has the same English text, even where two screens would want different wording. An unrelated string that happens to match cannot be translated differently.
- `lang/en.json` is ungrouped and unsorted, so two branches that add strings next to each other can conflict.
- A third language would need a new file and a new `Locale` case, and every Portuguese string would again be the key, which is awkward for a translator who does not read Portuguese.
- The assistant's system prompt and tool descriptions are in Portuguese on purpose, because the prompt tells the model which language to answer in, and the library's own data is mostly Portuguese.
