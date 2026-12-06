import { spawn } from 'node:child_process';
import { mkdtemp, readFile, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { once } from 'node:events';
import { setTimeout as delay } from 'node:timers/promises';

const DEFAULT_CHROME_PATH =
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const CHROME_FLAGS = [
    '--headless=new',
    '--remote-debugging-port=0',
    '--no-first-run',
    '--no-default-browser-check',
    '--hide-scrollbars',
    'about:blank',
];
const DEVTOOLS_PORT_FILE = 'DevToolsActivePort';
const LAUNCH_TIMEOUT_MS = 15_000;
const CHROME_EXIT_TIMEOUT_MS = 5_000;
const POLL_INTERVAL_MS = 100;
const WAIT_TIMEOUT_MS = 20_000;
const NAVIGATION_TIMEOUT_MS = 30_000;
const PROFILE_REMOVAL_RETRIES = 5;
const INTERRUPTED_EXIT_CODE = 1;
const JPEG_QUALITY = 90;

export class CaptureError extends Error {}

function chromePath() {
    return process.env.CHROME_PATH ?? DEFAULT_CHROME_PATH;
}

function withTimeout(promise, milliseconds, description) {
    let timer;
    const expired = new Promise((_, reject) => {
        timer = setTimeout(
            () => reject(new CaptureError(`Timed out ${description}`)),
            milliseconds,
        );
    });

    return Promise.race([promise, expired]).finally(() => clearTimeout(timer));
}

async function readDevToolsPort(profileDirectory) {
    try {
        const [port] = (
            await readFile(join(profileDirectory, DEVTOOLS_PORT_FILE), 'utf8')
        ).split('\n');

        return Number(port);
    } catch {
        return null;
    }
}

async function findPageSocketUrl(port) {
    const targets = await fetch(`http://127.0.0.1:${port}/json/list`)
        .then((response) => response.json())
        .catch(() => []);

    return targets.find((target) => target.type === 'page')
        ?.webSocketDebuggerUrl;
}

async function pageSocketUrl(profileDirectory, chrome) {
    const deadline = Date.now() + LAUNCH_TIMEOUT_MS;

    while (Date.now() < deadline) {
        if (chrome.exitCode !== null) {
            throw new CaptureError(
                `Chrome exited with code ${chrome.exitCode} before it opened a page`,
            );
        }

        const port = await readDevToolsPort(profileDirectory);
        const socketUrl = port ? await findPageSocketUrl(port) : undefined;

        if (socketUrl) {
            return socketUrl;
        }

        await delay(POLL_INTERVAL_MS);
    }

    throw new CaptureError('Chrome did not open a DevTools page in time');
}

async function stopChrome(chrome) {
    if (chrome.exitCode !== null || chrome.signalCode !== null) {
        return;
    }

    const exited = once(chrome, 'exit');
    chrome.kill('SIGTERM');

    const stoppedInTime = await Promise.race([
        exited.then(() => true),
        delay(CHROME_EXIT_TIMEOUT_MS).then(() => false),
    ]);

    if (!stoppedInTime) {
        chrome.kill('SIGKILL');
    }
}

export async function withBrowserPage(callback) {
    const profileDirectory = await mkdtemp(join(tmpdir(), 'releia-capture-'));
    const chrome = spawn(
        chromePath(),
        [...CHROME_FLAGS, `--user-data-dir=${profileDirectory}`],
        { stdio: 'ignore' },
    );
    const releaseChrome = killChromeOnExit(chrome);

    try {
        const page = await CdpPage.connect(
            await pageSocketUrl(profileDirectory, chrome),
        );

        try {
            return await callback(page);
        } finally {
            page.close();
        }
    } finally {
        releaseChrome();
        await stopChrome(chrome);
        await rm(profileDirectory, {
            recursive: true,
            force: true,
            maxRetries: PROFILE_REMOVAL_RETRIES,
        });
    }
}

/** Ctrl-C and other fatal exits skip finally blocks, so the process exit hook kills Chrome too. */
function killChromeOnExit(chrome) {
    const killChrome = () => chrome.kill('SIGKILL');
    const exitOnSignal = () => process.exit(INTERRUPTED_EXIT_CODE);

    process.once('exit', killChrome);
    process.once('SIGINT', exitOnSignal);
    process.once('SIGTERM', exitOnSignal);

    return () => {
        process.removeListener('exit', killChrome);
        process.removeListener('SIGINT', exitOnSignal);
        process.removeListener('SIGTERM', exitOnSignal);
    };
}

function serializeArgs(args) {
    return args.map((arg) => JSON.stringify(arg)).join(', ');
}

function describeException(details) {
    return details.exception?.description ?? details.text;
}

export class CdpPage {
    #socket;
    #nextId = 1;
    #pending = new Map();
    #eventWaiters = new Map();
    #exceptions = [];
    #frameListener = null;

    static async connect(webSocketUrl) {
        const socket = new WebSocket(webSocketUrl);

        await new Promise((resolve, reject) => {
            socket.addEventListener('open', resolve, { once: true });
            socket.addEventListener(
                'error',
                () =>
                    reject(
                        new CaptureError('Could not open the DevTools socket'),
                    ),
                { once: true },
            );
        });

        const page = new CdpPage(socket);
        await page.send('Runtime.enable');
        await page.send('Page.enable');

        return page;
    }

    constructor(socket) {
        this.#socket = socket;
        socket.addEventListener('message', ({ data }) =>
            this.#receive(JSON.parse(data)),
        );
        socket.addEventListener('close', () => this.#rejectPending());
    }

    #rejectPending() {
        for (const { reject } of this.#pending.values()) {
            reject(new CaptureError('The DevTools connection closed'));
        }

        this.#pending.clear();
    }

    #receive(message) {
        if (message.id !== undefined) {
            this.#settleResponse(message);

            return;
        }

        if (message.method === 'Page.screencastFrame') {
            this.#receiveFrame(message.params);

            return;
        }

        if (message.method === 'Runtime.exceptionThrown') {
            this.#exceptions.push(
                describeException(message.params.exceptionDetails),
            );
        }

        this.#eventWaiters.get(message.method)?.(message.params);
        this.#eventWaiters.delete(message.method);
    }

    #receiveFrame({ data, sessionId }) {
        this.send('Page.screencastFrameAck', { sessionId }).catch((error) =>
            this.#exceptions.push(error.message),
        );
        this.#frameListener?.(Buffer.from(data, 'base64'));
    }

    #settleResponse({ id, result, error }) {
        const { resolve, reject } = this.#pending.get(id);
        this.#pending.delete(id);

        if (error) {
            reject(new CaptureError(error.message));
        } else {
            resolve(result);
        }
    }

    send(method, params = {}) {
        const id = this.#nextId++;

        return new Promise((resolve, reject) => {
            this.#pending.set(id, { resolve, reject });
            this.#socket.send(JSON.stringify({ id, method, params }));
        });
    }

    #nextEvent(method) {
        return new Promise((resolve) =>
            this.#eventWaiters.set(method, resolve),
        );
    }

    async evaluate(expression) {
        const { result, exceptionDetails } = await this.send(
            'Runtime.evaluate',
            { expression, returnByValue: true, awaitPromise: true },
        );

        if (exceptionDetails) {
            throw new CaptureError(describeException(exceptionDetails));
        }

        return result.value;
    }

    /** The function runs in the page, so it cannot reference Node variables. */
    run(pageFunction, ...args) {
        return this.evaluate(
            `(${pageFunction.toString()})(${serializeArgs(args)})`,
        );
    }

    invoke(path, ...args) {
        return this.evaluate(`${path}(${serializeArgs(args)})`);
    }

    /** A page error must fail the run before a screenshot is written. */
    assertNoPageErrors() {
        if (this.#exceptions.length > 0) {
            const [first] = this.#exceptions;
            this.#exceptions = [];

            throw new CaptureError(`Page exception: ${first}`);
        }
    }

    async waitUntil(pageFunction, description, ...args) {
        const deadline = Date.now() + WAIT_TIMEOUT_MS;

        while (Date.now() < deadline) {
            this.assertNoPageErrors();

            if (
                await this.evaluate(
                    `Boolean((${pageFunction.toString()})(${serializeArgs(args)}))`,
                )
            ) {
                return;
            }

            await delay(POLL_INTERVAL_MS);
        }

        throw new CaptureError(`Timed out waiting for ${description}`);
    }

    async navigate(url) {
        const loaded = this.#nextEvent('Page.loadEventFired');
        const { errorText } = await this.send('Page.navigate', { url });

        if (errorText) {
            throw new CaptureError(`Navigation to ${url} failed: ${errorText}`);
        }

        await withTimeout(loaded, NAVIGATION_TIMEOUT_MS, `loading ${url}`);
    }

    setViewport({ width, height }) {
        return this.send('Emulation.setDeviceMetricsOverride', {
            width,
            height,
            deviceScaleFactor: 1,
            mobile: false,
        });
    }

    addScriptOnNewDocument(source) {
        return this.send('Page.addScriptToEvaluateOnNewDocument', { source });
    }

    async clickAt({ x, y }) {
        const button = { x, y, button: 'left', clickCount: 1 };

        await this.send('Input.dispatchMouseEvent', {
            type: 'mouseMoved',
            x,
            y,
        });
        await this.send('Input.dispatchMouseEvent', {
            type: 'mousePressed',
            ...button,
        });
        await this.send('Input.dispatchMouseEvent', {
            type: 'mouseReleased',
            ...button,
        });
    }

    async typeText(text, characterDelayMs = 0) {
        for (const character of text) {
            await this.send('Input.insertText', { text: character });
            await delay(characterDelayMs);
        }
    }

    /** Idle pages send no frames, so the recorder must keep each frame until the next one arrives. */
    async startScreencast(onFrame, { maxWidth, maxHeight }) {
        this.#frameListener = onFrame;
        await this.send('Page.startScreencast', {
            format: 'jpeg',
            quality: JPEG_QUALITY,
            maxWidth,
            maxHeight,
            everyNthFrame: 1,
        });
    }

    async stopScreencast() {
        this.#frameListener = null;
        await this.send('Page.stopScreencast');
    }

    async screenshot(outputPath) {
        this.assertNoPageErrors();

        const { data } = await this.send('Page.captureScreenshot', {
            format: 'png',
        });
        await writeFile(outputPath, Buffer.from(data, 'base64'));
    }

    close() {
        this.#socket.close();
    }
}
