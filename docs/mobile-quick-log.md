# Quick log on your phone

The quick log page (`/quick-log`) can be served from the Mac and installed on a phone as a home-screen app. It reads and writes the same SQLite file and the same `storage` folder (covers, photos) as the packaged desktop app, so sessions logged on either side show up on both.

## Setup

1. Install [Tailscale](https://tailscale.com/download) on the Mac and the phone and sign in to the same account.
2. Build the front-end assets once (and again after front-end changes): `npm run build`.
3. Generate and start the background service:

    ```bash
    php artisan releia:mobile-setup --load
    ```

    The command reads `docs/com.releia.quicklog.plist`, fills in the Tailscale address (from `tailscale ip -4`), the project path, the PHP binary and your home folder, and writes `~/Library/LaunchAgents/com.releia.quicklog.plist`. At the end it prints the URL to open on the phone and the name of the barcode Shortcut.

    | Option           | Effect                                                                                                         |
    | ---------------- | -------------------------------------------------------------------------------------------------------------- |
    | `--ip=100.x.y.z` | Use this address instead of asking Tailscale (also the way out when the `tailscale` command is not available). |
    | `--output=PATH`  | Write the plist somewhere else.                                                                                |
    | `--dry-run`      | Print the plist instead of writing it.                                                                         |
    | `--force`        | Overwrite an existing plist; without it the command refuses.                                                   |
    | `--load`         | Run `launchctl load` on the written file (macOS only).                                                         |

4. On the phone open `http://TAILSCALE_IP:8000/quick-log` (the command prints the exact URL) and choose "Add to Home Screen".

### Manual setup

If you prefer not to use the command, or need to change something it does not cover:

1. Copy `docs/com.releia.quicklog.plist` to `~/Library/LaunchAgents/`.
2. Replace `TAILSCALE_IP` with the output of `tailscale ip -4`, and `PROJECT_PATH`, `PHP_PATH` and `HOME_PATH` with your paths.
3. Run `launchctl load ~/Library/LaunchAgents/com.releia.quicklog.plist`.

The server binds to the Tailscale address only, because the app has no login: nothing outside your tailnet can reach it.

## Add books with the barcode

The **+ Book** button on the phone quick log runs an iOS Shortcut named `releia-livro`. The Shortcut scans the barcode of a book and opens a confirmation page served by the Mac, which looks the ISBN up in the same sources as the desktop app. A Shortcut file cannot be shipped in the repository, so build it once on the phone:

1. In the Shortcuts app create a shortcut named exactly `releia-livro`.
2. Add the action **Scan QR or Barcode**.
3. Add **Open URLs** with `http://TAILSCALE_IP:8000/quick-log/add?isbn=` followed by the scanned code (the **Barcode** variable of the previous action).

The page then shows one of four things: the book to confirm (choose Want to read, Reading or I've read it, which adds the book without a finish date), a notice that the book is already in the library with a **Read again** button, a short form when no source knows the code, or, after each save, the list of books added in the round with **Scan the next one**. Type an ISBN there when the barcode does not scan.

When the Mac is off, asleep or out of the tailnet, the Open URLs step fails and iOS shows its own error: Releia cannot answer a page the Mac does not serve.

## Lock screen widget

[`docs/scriptable/reading-timer.js`](scriptable/reading-timer.js) is a [Scriptable](https://scriptable.app) widget for the lock screen. While a session runs it shows the book and a live counter; when nothing is running it shows the book you last read, the last seven days and the streak. It reads `GET /quick-log/timer`.

1. Install Scriptable on the phone, create a script named `releia`, paste the file and replace `TAILSCALE_IP`.
2. Add a rectangular Scriptable widget to the lock screen and pick the script.

The counter ticks on its own, but iOS decides when the widget fetches the timer again, so starting, pausing or ending a session can take a few minutes to show. Running the script inside Scriptable refreshes it at once; the "atualizar widget" link at the bottom of the phone quick log does that through the `scriptable:///run/releia` URL.

After adding migrations, run `php artisan migrate` against the shared database (`DB_DATABASE="$HOME/Library/Application Support/releia/database/database.sqlite" php artisan migrate`).
