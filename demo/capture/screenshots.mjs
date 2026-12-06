import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { withBrowserPage } from './browser.mjs';
import {
    BOOK_PAGE_PATH_PATTERN,
    clickElement,
    NAMED_SHELVES_LABEL,
    openDemoPath,
    prepareDemoPage,
    REPOSITORY_ROOT,
    setFieldValue,
    settleDemoPage,
    SHELF_VIEW_LABEL,
} from './demo-session.mjs';

const OUTPUT_DIRECTORY = join(REPOSITORY_ROOT, 'docs/screenshots');
const ANIMATION_SETTLE_MS = 600;
const READER_BIO = 'I read a little every day, mostly Brazilian literature.';
const SAVED_TOAST_TEXT = 'Profile saved';
const BOOK_TITLE = 'Torto Arado';

async function capture(page, name) {
    await delay(ANIMATION_SETTLE_MS);
    await settleDemoPage(page);
    await page.screenshot(join(OUTPUT_DIRECTORY, `${name}.png`));
}

async function openBookPage(page) {
    await openDemoPath(page, '/library');
    await clickElement(page, 'a', BOOK_TITLE);
    await page.waitUntil(
        (pattern) => new RegExp(pattern).test(location.pathname),
        'the book page',
        BOOK_PAGE_PATH_PATTERN,
    );
}

async function openNamedShelves(page) {
    await openDemoPath(page, '/library');
    await clickElement(page, 'button', SHELF_VIEW_LABEL);
    await clickElement(page, 'button', NAMED_SHELVES_LABEL);
}

async function setReaderBio(page) {
    await openDemoPath(page, '/profile');
    await clickElement(page, 'button', 'Edit profile');
    await page.waitUntil(
        () => Boolean(document.querySelector('textarea')),
        'the profile dialog',
    );
    await setFieldValue(page, 'textarea', READER_BIO);
    await clickElement(page, '[role=dialog] button[type=submit]', 'Save');
    await page.waitUntil(
        (bio) =>
            !document.querySelector('[role=dialog]') &&
            document.body.innerText.includes(bio),
        'the saved bio',
        READER_BIO,
    );
    await page.waitUntil(
        (toast) => document.body.innerText.includes(toast),
        'the save toast',
        SAVED_TOAST_TEXT,
    );
    await page.waitUntil(
        (toast) => !document.body.innerText.includes(toast),
        'the save toast to close',
        SAVED_TOAST_TEXT,
    );
}

async function captureScreenshots(page) {
    await mkdir(OUTPUT_DIRECTORY, { recursive: true });

    await openDemoPath(page, '/');
    await capture(page, 'home');

    await openDemoPath(page, '/library');
    await capture(page, 'library');

    await openBookPage(page);
    await capture(page, 'book');

    await openNamedShelves(page);
    await capture(page, 'bookcase');

    await openDemoPath(page, '/stats');
    await capture(page, 'stats');

    await openDemoPath(page, '/wrapped');
    await capture(page, 'wrapped');

    await setReaderBio(page);
    await capture(page, 'profile');
}

try {
    await withBrowserPage(async (page) => {
        await prepareDemoPage(page);
        await captureScreenshots(page);
    });
    console.log(`Wrote screenshots to ${OUTPUT_DIRECTORY}`);
} catch (error) {
    console.error(`demo:screenshots failed: ${error.message}`);
    process.exitCode = 1;
}
