# Security policy

## Supported versions

Only the latest release receives fixes. Releases are listed on the [releases page](https://github.com/enzobreisc/releia/releases) and in the [changelog](CHANGELOG.md).

## Reporting a vulnerability

Please do not open a public issue for a security problem. Use GitHub's private reporting: on the repository, open **Security → Report a vulnerability**. Include what you found, the steps to reproduce it and the version. You should get an answer within a week, and a fix is released as a new version once it is ready.

## Threat model

Releia is a single-user app that keeps its data on your own Mac. The library, notes, reading history and assistant conversations live in one local SQLite database, and the app has no accounts and no login. Its only network boundary is optional: if you set up the phone quick log, a `launchd` agent serves the app on the Mac's [Tailscale](https://tailscale.com) address and nowhere else, so only devices signed in to your tailnet can reach it, and anyone who can reach it has full access to the library. The assistant runs on a model on your Mac through Ollama. What leaves the machine is limited to lookups: search terms and ISBNs sent to Open Library, Google Books, BrasilAPI and Estante Virtual to find books and prices, and, only if you configure web search, the question terms sent to your own SearXNG instance, which forwards them to the search engines it uses. The optional Google Books key is stored encrypted in the local database and is not part of the published app. The app is not notarized by Apple.

Out of scope: an attacker who already has access to your Mac or your tailnet, and the security of Ollama, SearXNG or Tailscale themselves.
