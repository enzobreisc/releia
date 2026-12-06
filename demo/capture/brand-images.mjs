import { mkdir, mkdtemp, readFile, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { withBrowserPage } from './browser.mjs';
import { REPOSITORY_ROOT, SCREEN } from './demo-session.mjs';

const HOME_SCREENSHOT = join(REPOSITORY_ROOT, 'docs/screenshots/home.png');
const LOCKUP_SVG = join(
    REPOSITORY_ROOT,
    'brand/releia-logo-pack/svg/lockup/horizontal-on-dark.svg',
);
const FONT_STYLESHEET_URL =
    'https://fonts.bunny.net/css2?family=Manrope:wght@400;500;600;700;800&display=swap';
const FONT = { family: 'Manrope', weight: 500, probeSize: 100 };

const BACKGROUND = '#141C2B';
const TAGLINE_COLOR = '#B9BDC4';
const PANEL_BORDER_COLOR = '#29303E';
const PANEL_FILL_COLOR = '#04060A';
const PANEL_BORDER_WIDTH = 2;
const PANEL_RADIUS = 24;
const TRANSPARENT = { r: 0, g: 0, b: 0, a: 0 };

const DESIGNS = [
    {
        name: 'banner',
        outputEnvironmentVariable: 'BANNER_OUT',
        defaultOutput: 'dist-demo/brand/banner.png',
        width: 1760,
        height: 680,
        canvasRadius: 28,
        lockup: { inkLeft: 80, inkWidth: 495, inkCenterY: 298 },
        tagline: {
            lines: ['Your reading history, as a heatmap.'],
            inkLeft: 80,
            firstLineWidth: 588,
            firstBaseline: 415,
            lineHeight: 1.2,
        },
        panel: { left: 838, top: 78, scale: 0.86 },
    },
    {
        name: 'social-preview',
        outputEnvironmentVariable: 'SOCIAL_OUT',
        defaultOutput: 'dist-demo/brand/social-preview.png',
        width: 1280,
        height: 640,
        canvasRadius: 0,
        lockup: { inkLeft: 72, inkWidth: 446, inkCenterY: 261 },
        tagline: {
            lines: ['Your reading history, as a', 'heatmap.'],
            inkLeft: 72,
            firstLineWidth: 376,
            firstBaseline: 366,
            lineHeight: 1.27,
        },
        panel: { left: 678, top: 70, scale: 0.66 },
    },
];

async function layoutCanvas(design) {
    const fontSpec = `${design.font.weight} ${design.font.probeSize}px ${design.font.family}`;

    await document.fonts.load(fontSpec);

    if (!document.fonts.check(fontSpec)) {
        throw new Error(`The ${design.font.family} font did not load`);
    }

    const lockup = document.querySelector('.lockup svg');
    const ink = lockup.getBBox();
    const scale = design.lockup.inkWidth / ink.width;
    const viewBox = lockup.viewBox.baseVal;
    const lockupBox = lockup.parentElement;

    lockup.style.width = `${viewBox.width * scale}px`;
    lockup.style.height = `${viewBox.height * scale}px`;
    lockupBox.style.left = `${design.lockup.inkLeft - ink.x * scale}px`;
    lockupBox.style.top = `${design.lockup.inkCenterY - (ink.y + ink.height / 2) * scale}px`;

    const tagline = document.querySelector('.tagline');
    const firstLine = tagline.querySelector('.line');

    tagline.style.fontSize = `${design.font.probeSize}px`;
    tagline.style.fontSize = `${(design.font.probeSize * design.tagline.firstLineWidth) / firstLine.getBoundingClientRect().width}px`;
    tagline.style.lineHeight = String(design.tagline.lineHeight);
    tagline.style.left = `${design.tagline.inkLeft}px`;
    tagline.style.top = '0px';

    const baselineOffset =
        tagline.querySelector('.baseline').getBoundingClientRect().top -
        tagline.getBoundingClientRect().top;
    tagline.style.top = `${design.tagline.firstBaseline - baselineOffset}px`;

    await Promise.all([...document.images].map((image) => image.decode()));
    window.brandReady = true;
}

function designHtml(design, assets) {
    const panelWidth = SCREEN.width * design.panel.scale;
    const panelHeight = SCREEN.height * design.panel.scale;
    const taglineLines = design.tagline.lines
        .map(
            (line, index) =>
                `<span class="line">${index === 0 ? '<span class="baseline"></span>' : ''}${line}</span>`,
        )
        .join('');

    return `<!doctype html>
<html><head><meta charset="utf-8">
<link rel="stylesheet" href="${FONT_STYLESHEET_URL}">
<style>
html, body { margin: 0; background: transparent; overflow: hidden; }
.canvas { position: relative; width: ${design.width}px; height: ${design.height}px; background: ${BACKGROUND}; border-radius: ${design.canvasRadius}px; overflow: hidden; }
.lockup { position: absolute; }
.lockup svg { display: block; }
.tagline { position: absolute; margin: 0; color: ${TAGLINE_COLOR}; font-family: '${FONT.family}'; font-weight: ${FONT.weight}; white-space: nowrap; }
.line { display: block; width: max-content; }
.baseline { display: inline-block; width: 0; height: 0; vertical-align: baseline; }
.panel { position: absolute; left: ${design.panel.left}px; top: ${design.panel.top}px; box-sizing: content-box; border: ${PANEL_BORDER_WIDTH}px solid ${PANEL_BORDER_COLOR}; border-radius: ${PANEL_RADIUS}px; background: ${PANEL_FILL_COLOR}; overflow: hidden; }
.panel img { display: block; width: ${panelWidth}px; height: ${panelHeight}px; }
</style></head>
<body>
<div class="canvas">
<div class="lockup">${assets.lockupSvg}</div>
<p class="tagline">${taglineLines}</p>
<div class="panel"><img src="${assets.screenshotDataUrl}" alt=""></div>
</div>
<script>(${layoutCanvas.toString()})(${JSON.stringify({ ...design, font: FONT })});</script>
</body></html>`;
}

async function loadAssets() {
    return {
        screenshotDataUrl: `data:image/png;base64,${(await readFile(HOME_SCREENSHOT)).toString('base64')}`,
        lockupSvg: await readFile(LOCKUP_SVG, 'utf8'),
    };
}

async function renderDesign(page, design, assets, workDirectory) {
    const htmlFile = join(workDirectory, `${design.name}.html`);
    const output = resolve(
        process.env[design.outputEnvironmentVariable] ??
            join(REPOSITORY_ROOT, design.defaultOutput),
    );

    await writeFile(htmlFile, designHtml(design, assets));
    await page.setViewport({ width: design.width, height: design.height });
    await page.navigate(pathToFileURL(htmlFile).href);
    await page.waitUntil(
        () => window.brandReady === true,
        `the ${design.name} layout`,
    );
    await page.send('Emulation.setDefaultBackgroundColorOverride', {
        color: TRANSPARENT,
    });
    await mkdir(dirname(output), { recursive: true });
    await page.screenshot(output);

    return output;
}

async function renderBrandImages() {
    const workDirectory = await mkdtemp(join(tmpdir(), 'releia-brand-'));

    try {
        const assets = await loadAssets();

        return await withBrowserPage(async (page) => {
            const outputs = [];

            for (const design of DESIGNS) {
                outputs.push(
                    await renderDesign(page, design, assets, workDirectory),
                );
            }

            return outputs;
        });
    } finally {
        await rm(workDirectory, { recursive: true, force: true });
    }
}

try {
    for (const output of await renderBrandImages()) {
        console.log(`Wrote ${output}`);
    }
} catch (error) {
    console.error(`demo:brand failed: ${error.message}`);
    process.exitCode = 1;
}
