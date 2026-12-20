import { mkdir, writeFile } from 'node:fs/promises';
import { dirname } from 'node:path';
import sharp from 'sharp';

const margin = 16;
// images are twice as large as their size on the page, so they look sharp on high density screens
const pixelRatio = 2;

const screenshotCss = `
    .demo-notice, .ea-sidebar-footer, [data-action-name='viewSource'],
    .sf-toolbar, .sf-minitoolbar, .sf-toolbarreset { display: none !important; }
`;
// Playwright stops the animations, but spinners are not always captured in the same position
const noAnimationsCss = '*, *::before, *::after { animation: none !important; }';
// duration in milliseconds of each image of a CSS animation
const loopFrameDuration = 40;

export async function capture(browser, baseUrl, shot, outputFile) {
    const { url, crop, lastElement, steps, width = 1100, height = 3000, colorScheme = 'light' } = shot;
    const context = await browser.newContext({
        colorScheme,
        deviceScaleFactor: pixelRatio,
        locale: 'en-US',
        // otherwise, menus and collapsible elements could be captured while they are still opening
        reducedMotion: shot.loopFrames ? 'no-preference' : 'reduce',
        viewport: { width, height },
    });

    try {
        await context.addInitScript((scheme) => localStorage.setItem('ea/colorScheme', scheme), colorScheme);
        const page = await context.newPage();
        page.setDefaultTimeout(10_000);

        const response = await page.goto(baseUrl + url, { waitUntil: 'load' });
        if (!response.ok()) {
            throw new Error(`The "${url}" page returned a ${response.status()} status code.`);
        }
        // the headless browser hides the scrollbar but keeps its reserved space, which misplaces dropdown menus
        await page.addStyleTag({ content: 'html { scrollbar-gutter: auto !important; }' });
        await steps?.(page);
        await page.addStyleTag({ content: screenshotCss + (shot.loopFrames ? '' : noAnimationsCss) });
        await page.evaluate(() => document.fonts.ready);

        await mkdir(dirname(outputFile), { recursive: true });
        if (shot.loopFrames) {
            const animation = await captureLoop(page, shot);
            await writeFile(outputFile, animation);

            return animation.length;
        }

        if (shot.frames) {
            const animation = await captureAnimation(page, shot);
            await writeFile(outputFile, animation);

            return animation.length;
        }

        const options = { animations: 'disabled' };
        if (crop) {
            const selectors = [crop].flat();
            for (const selector of selectors) {
                await page.locator(selector).first().waitFor();
            }
            options.clip = (await page.evaluate(isolateElements, { selectors, margin })).clip;
        }

        if (lastElement) {
            const box = await page.locator(lastElement).boundingBox();
            options.clip = { x: 0, y: 0, width, height: Math.ceil(box.y + box.height) };
        }

        const image = sharp(await page.screenshot(options)).removeAlpha();
        const optimizedImage = outputFile.endsWith('.webp')
            ? image.webp({ quality: 90 })
            : image.png({ palette: true, colours: shot.colors ?? 256, dither: 0, effort: 10, compressionLevel: 9 });
        const contents = await optimizedImage.toBuffer();
        await writeFile(outputFile, contents);

        return contents.length;
    } finally {
        await context.close();
    }
}

// Takes one image after each frame of the shot and joins them in an animated image. A frame moves
// the mouse to an element ("hover") or clicks on it ("click") and is displayed for "hold" milliseconds.
async function captureAnimation(page, { crop, frames }) {
    const cursorSteps = 6;
    const selectors = [crop].flat();
    const box = await page.locator(selectors[0]).first().boundingBox();
    let cursor = { x: box.x + box.width / 2, y: box.y + box.height + 4 };

    await page.evaluate(showMouseCursor);
    await page.mouse.move(cursor.x, cursor.y);
    selectors.push('.screenshot-cursor');

    const images = [];
    const takeImage = async (duration) => {
        // menus and hover styles are applied a moment after the mouse moves
        await page.evaluate(
            () => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)))
        );
        const scroll = 0 === images.length;
        const { clip, background } = await page.evaluate(isolateElements, { selectors, margin, scroll });
        const contents = await page.screenshot({ animations: 'disabled', clip });
        images.push({ contents, clip, background, duration });
    };

    await takeImage(800);
    for (const { hover, click, hold = 700 } of frames) {
        const target = await page
            .locator(hover ?? click)
            .first()
            .boundingBox();
        if (null === target) {
            throw new Error(`The "${hover ?? click}" element is not visible.`);
        }
        const destination = { x: target.x + target.width / 2, y: target.y + target.height / 2 };
        for (let step = 1; step <= cursorSteps; step++) {
            // the mouse slows down when it gets closer to the element
            const progress = 1 - (1 - step / cursorSteps) ** 2;
            await page.mouse.move(
                cursor.x + (destination.x - cursor.x) * progress,
                cursor.y + (destination.y - cursor.y) * progress
            );
            if (step < cursorSteps) {
                await takeImage(40);
            }
        }
        cursor = destination;
        if (click) {
            await page.mouse.down();
            await page.mouse.up();
        }
        await takeImage(hold);
    }
    images.at(-1).duration = 2500;

    // the images have different sizes (e.g. after opening a menu), so they are extended to the area that includes them all
    const left = Math.min(...images.map(({ clip }) => clip.x));
    const top = Math.min(...images.map(({ clip }) => clip.y));
    const right = Math.max(...images.map(({ clip }) => clip.x + clip.width));
    const bottom = Math.max(...images.map(({ clip }) => clip.y + clip.height));
    const sameSizeImages = await Promise.all(
        images.map(({ contents, clip, background }) =>
            sharp(contents)
                .removeAlpha()
                .extend({
                    left: (clip.x - left) * pixelRatio,
                    top: (clip.y - top) * pixelRatio,
                    right: (right - clip.x - clip.width) * pixelRatio,
                    bottom: (bottom - clip.y - clip.height) * pixelRatio,
                    background,
                })
                .png()
                .toBuffer()
        )
    );

    return joinImages(
        sameSizeImages,
        images.map(({ duration }) => duration)
    );
}

// Takes the given number of images of the CSS animations of the page and joins them in an animated
// image. All the animations take the same time in the image, so it can repeat without any jump.
async function captureLoop(page, { crop, loopFrames }) {
    const { clip } = await page.evaluate(isolateElements, { selectors: [crop].flat(), margin });
    const images = [];
    for (let frame = 0; frame < loopFrames; frame++) {
        await page.evaluate((progress) => {
            for (const animation of document.getAnimations()) {
                animation.pause();
                animation.currentTime = animation.effect.getComputedTiming().duration * progress;
            }
        }, frame / loopFrames);
        images.push(
            await sharp(await page.screenshot({ clip }))
                .removeAlpha()
                .png()
                .toBuffer()
        );
    }

    return joinImages(
        images,
        images.map(() => loopFrameDuration)
    );
}

function joinImages(images, durations) {
    return sharp(images, { join: { animated: true } })
        .webp({ lossless: true, effort: 6, loop: 0, delay: durations })
        .toBuffer();
}

// This runs in the browser. The headless browser doesn't display the mouse cursor, so this draws one.
function showMouseCursor() {
    const cursor = document.createElement('div');
    cursor.className = 'screenshot-cursor';
    cursor.style.cssText = 'position: fixed; z-index: 2147483647; pointer-events: none; line-height: 0;';
    cursor.innerHTML =
        '<svg width="16" height="22" viewBox="0 0 16 22"><path d="M1 1v17l4.5-4.2 3 7 2.6-1.1-3-6.9H15z" fill="#000" stroke="#fff" stroke-width="1.5" stroke-linejoin="round"/></svg>';
    document.body.append(cursor);
    document.addEventListener('mousemove', (event) => {
        cursor.style.left = `${event.clientX}px`;
        cursor.style.top = `${event.clientY}px`;
    });
}

// This runs in the browser. It hides everything except the given elements, so nothing else is
// visible in the margin of the image, and returns the smallest area that contains what they paint
// (many elements are as wide as the page, but their visible contents are much smaller).
function isolateElements({ selectors, margin, scroll = true }) {
    const elements = selectors.map((selector) => document.querySelector(selector));
    const ancestors = new Set();
    for (const element of elements) {
        for (let parent = element.parentElement; parent; parent = parent.parentElement) {
            ancestors.add(parent);
        }
    }

    const isTransparent = (color) => /^(transparent|rgba\(.*, 0\))$/.test(color);
    let pageElement = document.querySelector('.content-wrapper') ?? document.body;
    while (pageElement.parentElement && isTransparent(getComputedStyle(pageElement).backgroundColor)) {
        pageElement = pageElement.parentElement;
    }
    const background = getComputedStyle(pageElement).backgroundColor;
    const isPainted = (color) => !isTransparent(color) && color !== background;

    const setStyle = (element, styles) => {
        for (const [property, value] of Object.entries(styles)) {
            element.style.setProperty(property, value, 'important');
        }
    };
    for (const ancestor of ancestors) {
        setStyle(ancestor, { background: 'transparent', 'border-color': 'transparent', 'box-shadow': 'none' });
        for (const child of ancestor.children) {
            if (!ancestors.has(child) && !elements.some((element) => element.contains(child))) {
                setStyle(child, { visibility: 'hidden' });
            }
        }
    }
    setStyle(document.documentElement, { background });

    if (scroll) {
        elements[0].scrollIntoView({ block: 'center', behavior: 'instant' });
    }

    const area = { left: Infinity, top: Infinity, right: -Infinity, bottom: -Infinity };
    const addRect = (rect, clip) => {
        const left = Math.max(rect.left, clip.left);
        const top = Math.max(rect.top, clip.top);
        const right = Math.min(rect.right, clip.right);
        const bottom = Math.min(rect.bottom, clip.bottom);
        // elements for screen readers are visually hidden by making them 1px wide
        if (right - left > 1 && bottom - top > 0) {
            area.left = Math.min(area.left, left);
            area.top = Math.min(area.top, top);
            area.right = Math.max(area.right, right);
            area.bottom = Math.max(area.bottom, bottom);
        }
    };

    const paintedTags = ['IMG', 'INPUT', 'TEXTAREA', 'SELECT', 'CANVAS'];
    const addPaintedArea = (element, clip) => {
        const style = getComputedStyle(element);
        if ('none' === style.display || 'hidden' === style.visibility || '0' === style.opacity) {
            return;
        }

        const rect = element.getBoundingClientRect();
        const hasBorder = ['Top', 'Right', 'Bottom', 'Left'].some(
            (side) => parseFloat(style[`border${side}Width`]) > 0 && isPainted(style[`border${side}Color`])
        );
        const isSvg = 'svg' === element.tagName;
        const hasBackground =
            isPainted(style.backgroundColor) || 'none' !== style.backgroundImage || 'none' !== style.boxShadow;
        if (hasBorder || hasBackground || isSvg || paintedTags.includes(element.tagName)) {
            addRect(rect, clip);
        }
        if (isSvg) {
            return;
        }

        let childClip = clip;
        if ('visible' !== style.overflow) {
            childClip = {
                left: Math.max(clip.left, rect.left),
                top: Math.max(clip.top, rect.top),
                right: Math.min(clip.right, rect.right),
                bottom: Math.min(clip.bottom, rect.bottom),
            };
        }
        for (const child of element.childNodes) {
            if (Node.ELEMENT_NODE === child.nodeType) {
                addPaintedArea(child, childClip);
            } else if (Node.TEXT_NODE === child.nodeType && '' !== child.data.trim()) {
                const range = document.createRange();
                range.selectNodeContents(child);
                addRect(range.getBoundingClientRect(), childClip);
            }
        }
    };
    for (const element of elements) {
        const { top, bottom } = element.getBoundingClientRect();
        if (top < 0 || bottom > innerHeight) {
            throw new Error('The elements do not fit in the window. Set a larger "height" in this shot.');
        }
        addPaintedArea(element, { left: 0, top: 0, right: innerWidth, bottom: innerHeight });
    }

    if (!Number.isFinite(area.left)) {
        throw new Error('The elements are empty or hidden, so there is nothing to capture.');
    }

    const x = Math.max(0, Math.floor(area.left - margin));
    const y = Math.max(0, Math.floor(area.top - margin));

    const clip = { x, y, width: Math.ceil(area.right + margin) - x, height: Math.ceil(area.bottom + margin) - y };

    // colors can use any CSS format (e.g. oklch), so the browser converts them to RGB
    const canvas = new OffscreenCanvas(1, 1).getContext('2d', { willReadFrequently: true });
    canvas.fillStyle = background;
    canvas.fillRect(0, 0, 1, 1);
    const [r, g, b] = canvas.getImageData(0, 0, 1, 1).data;

    return { clip, background: { r, g, b } };
}
