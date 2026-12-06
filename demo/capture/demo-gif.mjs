import { execFile } from 'node:child_process';
import {
    copyFile,
    mkdir,
    mkdtemp,
    rm,
    stat,
    writeFile,
} from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { setTimeout as delay } from 'node:timers/promises';
import { CaptureError, withBrowserPage } from './browser.mjs';
import {
    BOOK_PAGE_PATH_PATTERN,
    NAMED_SHELVES_LABEL,
    openDemoPath,
    prepareDemoPage,
    REPOSITORY_ROOT,
    SCREEN,
    settleDemoPage,
    SHELF_VIEW_LABEL,
    waitForVisible,
} from './demo-session.mjs';

const execFileAsync = promisify(execFile);
const OUTPUT_FILE = join(REPOSITORY_ROOT, 'docs/demo.gif');
const GIF_WIDTH = 960;
const GIF_HEIGHT = (SCREEN.height * GIF_WIDTH) / SCREEN.width;
const GIF_FRAMES_PER_SECOND = 20;
/** Resampling to a fixed rate keeps every GIF delay above the 10 ms that browsers round up to 100 ms. */
const CONSTANT_RATE_FILTER = `fps=${GIF_FRAMES_PER_SECOND}`;
const BYTES_PER_MEGABYTE = 1024 * 1024;
const GIF_MAX_MEGABYTES = 7;
const SEARCH_TEXT = 'The Pragmatic Programmer';
const TYPING_DELAY_MS = 55;
const CURSOR_TRAVEL_MS = 380;
const CURSOR_PRESS_MS = 140;
const CURSOR_CSS = [
    'position:fixed',
    'left:0',
    'top:0',
    'width:26px',
    'height:26px',
    'border-radius:50%',
    'border:2px solid rgba(255,255,255,0.9)',
    'box-shadow:0 0 0 1px rgba(0,0,0,0.6)',
    'pointer-events:none',
    'z-index:2147483647',
    'transition:transform 320ms ease-in-out, background 120ms',
].join(';');
const CURSOR_IDLE = {
    css: CURSOR_CSS,
    background: 'rgba(255,255,255,0.18)',
    scale: 1,
};
const CURSOR_PRESSED = {
    css: CURSOR_CSS,
    background: 'rgba(96,165,250,0.55)',
    scale: 0.8,
};
const HOLD_MS = {
    home: 1800,
    beforeSave: 1000,
    bookPage: 1400,
    library: 1400,
    shelf: 1600,
    statistics: 1400,
    wrapped: 2000,
};

async function clickWithCursor(page, selector, label = '') {
    const point = await page.invoke('releiaCapture.centerOf', selector, label);

    await page.invoke('releiaCapture.moveCursor', point, CURSOR_IDLE);
    await delay(CURSOR_TRAVEL_MS);
    await page.invoke('releiaCapture.moveCursor', point, CURSOR_PRESSED);
    await delay(CURSOR_PRESS_MS);
    await page.clickAt(point);
    await page.invoke('releiaCapture.moveCursor', point, CURSOR_IDLE);
}

async function waitForPathThenSettle(page, pathSuffix) {
    await page.waitUntil(
        (suffix) => location.pathname.endsWith(suffix),
        `the page ${pathSuffix}`,
        pathSuffix,
    );
    await settleDemoPage(page);
}

async function addBookFromSearch(page) {
    await waitForVisible(page, 'input[type=search]', '');
    await clickWithCursor(page, 'input[type=search]');
    await page.typeText(SEARCH_TEXT, TYPING_DELAY_MS);
    await clickWithCursor(page, 'button[type=submit]', 'Search');

    await waitForVisible(page, 'button', '+ 11 editions');
    await clickWithCursor(page, 'button', '+ 11 editions');
    await waitForVisible(page, 'button', 'Addison-Wesley');
    await clickWithCursor(page, 'button', 'Addison-Wesley');

    await waitForVisible(page, 'button[type=submit]', 'Add book');
    await delay(HOLD_MS.beforeSave);
    await clickWithCursor(page, 'button[type=submit]', 'Add book');
    await page.waitUntil(
        (pattern) => new RegExp(pattern).test(location.pathname),
        'the new book page',
        BOOK_PAGE_PATH_PATTERN,
    );
    await settleDemoPage(page);
}

/** Home to Wrapped: add a book, then the library, the named shelves, statistics and wrapped. */
async function performStory(page) {
    await delay(HOLD_MS.home);

    await clickWithCursor(page, 'a', 'Add book');
    await addBookFromSearch(page);
    await delay(HOLD_MS.bookPage);

    await clickWithCursor(page, 'a', 'Library');
    await waitForPathThenSettle(page, '/library');
    await delay(HOLD_MS.library);

    await clickWithCursor(page, 'button', SHELF_VIEW_LABEL);
    await clickWithCursor(page, 'button', NAMED_SHELVES_LABEL);
    await delay(HOLD_MS.shelf);

    await clickWithCursor(page, 'a', 'Statistics');
    await waitForPathThenSettle(page, '/stats');
    await delay(HOLD_MS.statistics);

    await clickWithCursor(page, 'a', 'Wrapped');
    await waitForPathThenSettle(page, '/wrapped');
    await delay(HOLD_MS.wrapped);
}

async function recordStory(page) {
    const frames = [];
    const startedAt = performance.now();
    const elapsedSeconds = () => (performance.now() - startedAt) / 1000;

    await page.startScreencast(
        (data) => frames.push({ data, offsetSeconds: elapsedSeconds() }),
        { maxWidth: GIF_WIDTH, maxHeight: GIF_HEIGHT },
    );

    try {
        await performStory(page);
    } finally {
        await page.stopScreencast();
    }

    return { frames, endSeconds: elapsedSeconds() };
}

async function writeFrames({ frames }, frameDirectory) {
    return Promise.all(
        frames.map(async ({ data, offsetSeconds }, index) => {
            const file = join(
                frameDirectory,
                `frame-${String(index).padStart(5, '0')}.jpg`,
            );

            await writeFile(file, data);

            return { file, offsetSeconds };
        }),
    );
}

function concatList(frames, endSeconds) {
    const entries = frames.flatMap((frame, index) => {
        const nextOffset = frames[index + 1]?.offsetSeconds ?? endSeconds;

        return [
            `file '${frame.file}'`,
            `duration ${(nextOffset - frame.offsetSeconds).toFixed(3)}`,
        ];
    });
    const lastFrame = frames.at(-1).file;

    return ['ffconcat version 1.0', ...entries, `file '${lastFrame}'`].join(
        '\n',
    );
}

async function encodeGif(recording, workDirectory) {
    if (recording.frames.length === 0) {
        throw new CaptureError('Chrome painted no frames during the story');
    }

    const frameDirectory = join(workDirectory, 'frames');
    const listFile = join(workDirectory, 'frames.ffconcat');
    const paletteFile = join(workDirectory, 'palette.png');
    const gifFile = join(workDirectory, 'demo.gif');
    const concatInput = [
        '-v',
        'error',
        '-y',
        '-f',
        'concat',
        '-safe',
        '0',
        '-i',
        listFile,
    ];

    await mkdir(frameDirectory);
    const frames = await writeFrames(recording, frameDirectory);
    await writeFile(listFile, concatList(frames, recording.endSeconds));

    await execFileAsync('ffmpeg', [
        ...concatInput,
        '-vf',
        `${CONSTANT_RATE_FILTER},palettegen=stats_mode=full`,
        paletteFile,
    ]);
    await execFileAsync('ffmpeg', [
        ...concatInput,
        '-i',
        paletteFile,
        '-lavfi',
        `${CONSTANT_RATE_FILTER}[frames];[frames][1:v]paletteuse=dither=sierra2_4a`,
        '-loop',
        '0',
        gifFile,
    ]);

    const { size } = await stat(gifFile);

    if (size > GIF_MAX_MEGABYTES * BYTES_PER_MEGABYTE) {
        throw new CaptureError(
            `The GIF is ${(size / BYTES_PER_MEGABYTE).toFixed(1)} MB, over the ${GIF_MAX_MEGABYTES} MB limit`,
        );
    }

    return gifFile;
}

async function captureDemoGif() {
    const workDirectory = await mkdtemp(join(tmpdir(), 'releia-gif-'));

    try {
        const recording = await withBrowserPage(async (page) => {
            await prepareDemoPage(page);
            await openDemoPath(page, '/');

            return recordStory(page);
        });

        await copyFile(await encodeGif(recording, workDirectory), OUTPUT_FILE);
    } finally {
        await rm(workDirectory, { recursive: true, force: true });
    }
}

try {
    await captureDemoGif();
    console.log(`Wrote ${OUTPUT_FILE}`);
} catch (error) {
    console.error(`demo:gif failed: ${error.message}`);
    process.exitCode = 1;
}
