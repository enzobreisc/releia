import { fileURLToPath } from 'node:url';
import { CaptureError } from './browser.mjs';

export const DEMO_URL = process.env.DEMO_URL ?? 'http://localhost:4173/releia';
export const SCREEN = { width: 1440, height: 900 };
export const REPOSITORY_ROOT = fileURLToPath(
    new URL('../../', import.meta.url),
);

const ENTERED_STORAGE_KEY = 'releia-demo:entered';
const HIDE_DEMO_BAR_CSS = '.demo-frame > header { display: none !important; }';
const LANGUAGE_GROUP_SELECTOR = '[role=group] button';
const ENGLISH_LABEL = 'EN';

export const SHELF_VIEW_LABEL = 'Shelf';
export const NAMED_SHELVES_LABEL = 'My shelves';
export const BOOK_PAGE_PATH_PATTERN = '/library/\\d+$';

const PAGE_HELPERS = {
    inView: (element) => {
        const rect = element.getBoundingClientRect();

        return (
            rect.width > 0 &&
            rect.height > 0 &&
            rect.bottom > 0 &&
            rect.right > 0 &&
            rect.top < innerHeight &&
            rect.left < innerWidth
        );
    },
    findRendered: (selector, label) =>
        [...document.querySelectorAll(selector)].find(
            (element) =>
                element.textContent.trim().startsWith(label) &&
                element.getClientRects().length > 0,
        ) ?? null,
    centerOf: (selector, label) => {
        const match = releiaCapture.findRendered(selector, label);

        if (!match) {
            throw new Error(
                `No rendered "${selector}" starting with "${label}"`,
            );
        }

        if (!releiaCapture.inView(match)) {
            match.scrollIntoView({ block: 'center' });
        }

        const rect = match.getBoundingClientRect();

        return { x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 };
    },
    settleState: () => {
        const images = [...document.images].filter(releiaCapture.inView);

        return {
            mounted: document.querySelector('.demo-frame-body') !== null,
            fontsLoaded: document.fonts.status === 'loaded',
            pendingImages: images.filter((image) => !image.complete).length,
            brokenImages: images
                .filter((image) => image.complete && image.naturalWidth === 0)
                .map((image) => image.currentSrc),
        };
    },
    frameBox: () => {
        const rect = document
            .querySelector('.demo-frame-body')
            .getBoundingClientRect();

        return {
            top: rect.top,
            height: rect.height,
            viewportHeight: innerHeight,
        };
    },
    scrollFrameToTop: () =>
        document.querySelector('.demo-frame-body').scrollTo(0, 0),
    setFieldValue: (selector, value) => {
        const field = document.querySelector(selector);
        const prototype = Object.getPrototypeOf(field);

        Object.getOwnPropertyDescriptor(prototype, 'value').set.call(
            field,
            value,
        );
        field.dispatchEvent(new Event('input', { bubbles: true }));
    },
    moveCursor: (point, look) => {
        let cursor = document.getElementById('capture-cursor');

        if (!cursor) {
            cursor = document.createElement('div');
            cursor.id = 'capture-cursor';
            cursor.style.cssText = look.css;
            document.body.append(cursor);
        }

        cursor.style.transform = `translate(${point.x}px, ${point.y}px) translate(-50%, -50%) scale(${look.scale})`;
        cursor.style.background = look.background;
    },
};

function hideDemoBar(css) {
    const insertStyle = () => {
        if (document.getElementById('capture-demo-bar')) {
            return;
        }

        const style = document.createElement('style');
        style.id = 'capture-demo-bar';
        style.textContent = css;
        document.head.append(style);
    };

    if (document.head) {
        insertStyle();
    } else {
        document.addEventListener('DOMContentLoaded', insertStyle);
    }
}

function helpersSource() {
    const members = Object.entries(PAGE_HELPERS).map(
        ([name, helper]) => `${name}: ${helper.toString()}`,
    );

    return `window.releiaCapture = { ${members.join(',\n')} };`;
}

async function waitUntilLoaded(page) {
    await page.waitUntil(() => {
        const state = releiaCapture.settleState();

        return state.mounted && state.fontsLoaded && state.pendingImages === 0;
    }, 'fonts and covers to load');

    const { brokenImages } = await page.invoke('releiaCapture.settleState');

    if (brokenImages.length > 0) {
        throw new CaptureError(
            `Broken images in view: ${brokenImages.join(', ')}`,
        );
    }
}

async function assertFillsFrame(page) {
    const frame = await page.invoke('releiaCapture.frameBox');

    if (frame.top !== 0 || frame.height !== frame.viewportHeight) {
        throw new CaptureError(
            `The app does not fill the frame: ${JSON.stringify(frame)}`,
        );
    }
}

/** Run after every navigation and before every capture: the page must be loaded, scrolled to the top and fill the frame. */
export async function settleDemoPage(page) {
    await waitUntilLoaded(page);
    await page.invoke('releiaCapture.scrollFrameToTop');
    await assertFillsFrame(page);
}

export async function openDemoPath(page, path) {
    await page.navigate(`${DEMO_URL}${path}`);
    await settleDemoPage(page);
}

export async function prepareDemoPage(page) {
    await page.setViewport(SCREEN);
    await page.addScriptOnNewDocument(
        `localStorage.setItem(${JSON.stringify(ENTERED_STORAGE_KEY)}, 'true');\n${helpersSource()}`,
    );
    await page.navigate(`${DEMO_URL}/`);
    await waitUntilLoaded(page);
    await clickElement(page, LANGUAGE_GROUP_SELECTOR, ENGLISH_LABEL);
    await page.waitUntil(
        () => document.documentElement.lang === 'en-US',
        'the English interface',
    );
    await page.addScriptOnNewDocument(
        `(${hideDemoBar.toString()})(${JSON.stringify(HIDE_DEMO_BAR_CSS)});`,
    );
    await page.run(hideDemoBar, HIDE_DEMO_BAR_CSS);
}

export async function clickElement(page, selector, label = '') {
    await page.clickAt(
        await page.invoke('releiaCapture.centerOf', selector, label),
    );
}

export function waitForVisible(page, selector, label) {
    return page.waitUntil(
        (selectorArg, labelArg) =>
            releiaCapture.findRendered(selectorArg, labelArg) !== null,
        `"${selector}" starting with "${label}"`,
        selector,
        label,
    );
}

export function setFieldValue(page, selector, value) {
    return page.invoke('releiaCapture.setFieldValue', selector, value);
}
