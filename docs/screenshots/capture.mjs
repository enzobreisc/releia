import { execFileSync } from 'node:child_process';
import { copyFile, mkdir } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';
import { withBrowserPage } from '../../demo/capture/browser.mjs';

const SCREENSHOTS_DIRECTORY = dirname(fileURLToPath(import.meta.url));
const REPOSITORY_ROOT = resolve(SCREENSHOTS_DIRECTORY, '../..');
const BASE_URL = process.env.BASE_URL ?? 'http://127.0.0.1:8765';

const DESKTOP = {
    width: 1440,
    height: 900,
    deviceScaleFactor: 1,
    mobile: false,
};
const PHONE = { width: 390, height: 844, deviceScaleFactor: 2, mobile: true };

const COVERS_LABEL = 'Covers';
const SHELF_LABEL = 'Shelf';
const START_TIMER_LABEL = 'Read with stopwatch';
const FINISH_SESSION_LABEL = 'Finish session';

const SETTLE_MS = 900;
const BOOK_PATH = '/library/1';
const OWNED_ISBN = '9780132350884';
const UNKNOWN_ISBN = '9791234501234';
const RUNNING_TIMER_MINUTES = 14;
const RUNNING_TIMER_EXTRA_SECONDS = 37;

const README_IMAGES = [
    'home',
    'library',
    'bookcase',
    'book',
    'stats',
    'wrapped',
    'profile',
];

async function useViewport(page, { width, height, deviceScaleFactor, mobile }) {
    await page.send('Emulation.setDeviceMetricsOverride', {
        width,
        height,
        deviceScaleFactor,
        mobile,
    });
    await page.send('Emulation.setTouchEmulationEnabled', { enabled: mobile });
}

async function open(page, path) {
    await page.navigate(`${BASE_URL}${path}`);
    await page.waitUntil(
        () => Boolean(document.querySelector('#app')?.children.length),
        'the page to render',
    );
    await delay(SETTLE_MS);
}

async function clickByText(page, selector, text) {
    await page.waitUntil(
        (cssSelector, label) =>
            [...document.querySelectorAll(cssSelector)].some((element) =>
                element.textContent.trim().startsWith(label),
            ),
        `"${text}"`,
        selector,
        text,
    );
    await page.run(
        (cssSelector, label) =>
            [...document.querySelectorAll(cssSelector)]
                .find((element) => element.textContent.trim().startsWith(label))
                .click(),
        selector,
        text,
    );
    await delay(SETTLE_MS);
}

async function takeScreenshot(page, relativePath) {
    const path = join(SCREENSHOTS_DIRECTORY, relativePath);
    await mkdir(dirname(path), { recursive: true });
    await page.screenshot(path);
    console.log(`  ${relativePath}`);
}

function backdateRunningTimer() {
    const startedSecondsAgo =
        RUNNING_TIMER_MINUTES * 60 + RUNNING_TIMER_EXTRA_SECONDS;
    const script = [
        "$timer = App\\Models\\Setting::get('reading_timer');",
        `$timer['started_at'] = now()->subSeconds(${startedSecondsAgo})->toIso8601String();`,
        "App\\Models\\Setting::put('reading_timer', $timer);",
    ].join(' ');

    execFileSync('php', ['artisan', 'tinker', `--execute=${script}`], {
        cwd: REPOSITORY_ROOT,
        stdio: 'ignore',
    });
}

async function captureDesktop(page) {
    await useViewport(page, DESKTOP);

    await open(page, '/');
    await takeScreenshot(page, 'desktop/home.png');

    await page.run(() =>
        window.dispatchEvent(
            new KeyboardEvent('keydown', { key: 'p', metaKey: true }),
        ),
    );
    await page.waitUntil(
        () => Boolean(document.querySelector('[role=dialog], [cmdk-root]')),
        'the command palette',
    );
    await delay(SETTLE_MS);
    await takeScreenshot(page, 'desktop/command-palette.png');

    await open(page, '/library');
    await clickByText(page, 'button', COVERS_LABEL);
    await takeScreenshot(page, 'desktop/library.png');
    await clickByText(page, 'button', SHELF_LABEL);
    await takeScreenshot(page, 'desktop/bookcase.png');
    await clickByText(page, 'button', COVERS_LABEL);

    const pages = [
        ['book', BOOK_PATH],
        ['stats', '/stats'],
        ['wrapped', '/wrapped'],
        ['profile', '/profile'],
        ['queue', '/queue'],
        ['shopping', '/shopping'],
        ['suggestions', '/suggestions'],
        ['assistant', '/assistant'],
    ];

    for (const [name, path] of pages) {
        await open(page, path);
        await takeScreenshot(page, `desktop/${name}.png`);
    }
}

async function captureQuickLog(page) {
    await open(page, '/quick-log');
    await takeScreenshot(page, 'mobile/quick-log.png');

    await clickByText(page, 'button', START_TIMER_LABEL);
    await page.waitUntil(
        (label) => document.body.innerText.includes(label),
        'the running timer',
        FINISH_SESSION_LABEL,
    );
    backdateRunningTimer();
    await open(page, '/quick-log');
    await takeScreenshot(page, 'mobile/quick-log-timer.png');
}

async function captureBarcodePages(page) {
    await open(page, '/quick-log/add');
    await takeScreenshot(page, 'mobile/quick-log-add.png');

    await open(page, `/quick-log/add?isbn=${OWNED_ISBN}`);
    await takeScreenshot(page, 'mobile/quick-log-add-owned.png');

    await open(page, `/quick-log/add?isbn=${UNKNOWN_ISBN}`);
    await takeScreenshot(page, 'mobile/quick-log-add-unknown.png');
}

async function capturePhone(page) {
    await useViewport(page, PHONE);

    await captureQuickLog(page);
    await captureBarcodePages(page);

    await open(page, '/library');
    await takeScreenshot(page, 'mobile/library.png');
}

async function refreshReadmeImages() {
    for (const name of README_IMAGES) {
        await copyFile(
            join(SCREENSHOTS_DIRECTORY, `desktop/${name}.png`),
            join(SCREENSHOTS_DIRECTORY, `${name}.png`),
        );
    }
}

try {
    await withBrowserPage(async (page) => {
        await captureDesktop(page);
        await capturePhone(page);
    });
    await refreshReadmeImages();
    console.log(`Wrote screenshots to ${SCREENSHOTS_DIRECTORY}`);
} catch (error) {
    console.error(`screenshots failed: ${error.message}`);
    process.exitCode = 1;
}
