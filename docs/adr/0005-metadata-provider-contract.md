# 0005. Look up book metadata behind one contract, Open Library first

- Status: Accepted
- Date: 2026-10-14 (`8904865` adds `BookLookupService` with Open Library and Google Books); 2026-10-17 (`2a0dff0` adds BrasilAPI)

## Context

Adding a book should take seconds, with a cover. No single public source is complete for Brazilian editions: Open Library has no key and good covers but patchy Brazilian data; BrasilAPI knows Brazilian ISBNs; Google Books has broad coverage but a shared daily quota that often refuses requests without a personal key.

## Decision

Each source implements `MetadataProvider` (`findByIsbn` and `search`) and returns `BookCandidate` value objects. `BookLookupService` owns the policy:

- Open Library is asked first.
- An ISBN looks up one exact edition; other text is a title search, repeated without the publisher hint when that finds nothing.
- When fewer than five results come back, Google Books tops them up. BrasilAPI covers Brazilian ISBNs.
- Results are cached for 30 days, and editions are ordered Brazilian first, then publishers already in the library, then with a cover, then the most recent.

The user can paste a Google Books key in Settings; it is stored encrypted and never shipped in the app.

## Consequences

- A new source is one class, and tests fake the HTTP layer instead of the provider (`tests/open-library`, `tests/google-books` hold the fixtures).
- A source that is down degrades the result instead of failing the screen; the suggestion search stops cleanly when Open Library is unavailable.
- Merging results from several sources means the same edition can arrive in different shapes. `BookLookupService` carries normalization and de-duplication code that a single source would not need.
- The app depends on the goodwill and the schemas of three free services, and on a cache to avoid hammering them. A source changing its response shape breaks lookups until the fixture and the provider are updated.
- The "Portuguese editions with a Brazilian ISBN" filter makes new-book searches by foreign authors return few books. That is a product choice, documented as a limitation of the assistant.
- Prices are not behind this contract: Estante Virtual has no API, so [`EstanteVirtualProvider`](../../app/Services/PriceLookup/EstanteVirtualProvider.php) reads its pages and can be blocked.
