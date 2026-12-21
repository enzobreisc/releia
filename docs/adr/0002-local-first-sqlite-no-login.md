# 0002. SQLite, local-first, no login, Tailscale as the boundary

- Status: Accepted
- Date: 2026-10-14 (`40bd5f0` removes the starter kit's authentication); 2026-10-26 (`dbf6d3e` makes the quick log installable on the phone)

## Context

The data is personal: reading history, notes, a wish list. There is one user. Hosting it would mean accounts, a server to run and pay for, and a privacy question that does not need to exist. The app also has to work on a plane. Later, the author wanted to log a reading session from the phone while reading, which needs the phone to reach the same data.

## Decision

- Store everything in one local SQLite file. Covers and photos live in the app's `storage` folder. The queue and the cache use the database driver too.
- Have no login. The starter kit's authentication was removed on the first day.
- For the phone, serve the same app from the Mac with a `launchd` agent that binds to the Mac's [Tailscale](https://tailscale.com) address only, with `DB_DATABASE` and `LARAVEL_STORAGE_PATH` pointing at the desktop app's files ([`docs/com.releia.quicklog.plist`](../com.releia.quicklog.plist)). The network boundary is the tailnet: a device that is not signed in to the user's Tailscale account cannot connect.

## Consequences

- No account, no server cost, no sync service, and the app works offline. A backup is a copy of one file.
- Both shells write to one database, so a session logged on the phone shows on the Mac with no sync logic. SQLite serializes writes, which is enough for one reader logging a few sessions a day.
- Security rests on the tailnet and on the Mac. Anyone on the tailnet, or anyone using the Mac, has full access. This is accepted for a single-user tool and written down in [SECURITY.md](../../SECURITY.md).
- The phone works only while the Mac is on, awake and in the tailnet. The Shortcut fails with iOS's own error otherwise.
- The server is plain HTTP inside the tailnet, which Tailscale encrypts at the network layer.
- Migrating to a multi-user or hosted setup would need authentication, authorization and a different database. That is a rewrite of the boundary, not a toggle, and it is not planned.
