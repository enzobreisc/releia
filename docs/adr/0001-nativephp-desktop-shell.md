# 0001. Ship the Laravel app as a desktop app with NativePHP

- Status: Accepted
- Date: 2026-10-14 (`cbaca90` installs NativePHP Desktop; `c491663` adds the menu bar window and global shortcut)

## Context

The app is for one reader on one Mac. It needs a window that feels like an app, a menu bar entry and a global shortcut to log a reading session without switching context, and it must work offline. The author's stack is Laravel and React; a second codebase in Swift or Electron-only JavaScript would double the work for a personal project.

## Decision

Build a normal Laravel + Inertia + React application and package it with [NativePHP Desktop](https://nativephp.com), which bundles PHP and the app into Electron. The shell code is limited to `NativeAppServiceProvider` (the main window) and `app/Native/QuickLog.php` (menu bar window and shortcut). NativePHP also starts the queue worker declared in `config/nativephp.php`.

## Consequences

- One codebase and one language for the domain: services, tests and static analysis are the same ones a web app would use, and the app can run as a plain web server in development (`composer dev`).
- The app can serve the same pages to another device, which the phone quick log relies on (see [0002](0002-local-first-sqlite-no-login.md)).
- The bundle is large (Electron plus PHP) and only Apple Silicon is built.
- The app is not notarized, so the first launch needs **Open Anyway** or removing the quarantine flag. Notarization needs a paid Apple developer account.
- The built-in PHP server answers one request at a time. Anything slow has to run in the queue worker, which shaped the assistant ([0008](0008-explicit-agent-budgets.md)).
- The global shortcut reaches the app as an HTTP call from Electron, so its listener is registered on every request (`AppServiceProvider::boot`).
- The app depends on a young framework whose native API can change between releases, and the suite cannot exercise the Electron side.
