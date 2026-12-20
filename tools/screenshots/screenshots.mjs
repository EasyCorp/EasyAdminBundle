// Takes the screenshots of the docs: downloads the EasyAdmin Demo to a temporary directory, changes
// it to use this checkout of the bundle with its default design, and captures the pages listed in
// shots.mjs. Run it with "make screenshots" or, to update some images, "make screenshots only=form".

import { statSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';
import { capture } from './capture.mjs';
import { serveDemo, setUpDemo } from './demo.mjs';
import { patches, shots } from './shots.mjs';

const imagesDir = resolve(dirname(fileURLToPath(import.meta.url)), '../../doc/images');
const filter = process.argv[2] ?? '';
const parallelPages = 4;

const pendingShots = shots.filter(({ file }) => file.includes(filter));
if (0 === pendingShots.length) {
    throw new Error(`No screenshot has a file name that contains "${filter}".`);
}

console.log('Preparing the demo...');
setUpDemo(patches);
const demo = await serveDemo();
let browser;
// the PHP server runs in its own process group, so Ctrl+C doesn't stop it
for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => {
        demo.stop();
        process.exit(1);
    });
}

async function captureNextShots() {
    for (let shot = pendingShots.shift(); shot; shot = pendingShots.shift()) {
        const file = resolve(imagesDir, shot.file);
        const previousSize = statSync(file, { throwIfNoEntry: false })?.size;
        try {
            const size = await capture(browser, demo.url, shot, file);
            const inKb = (bytes) => `${(bytes / 1024).toFixed(1)} KB`;
            console.log(`${shot.file}: ${inKb(size)}${previousSize ? ` (before: ${inKb(previousSize)})` : ''}`);
        } catch (error) {
            console.error(`${shot.file}: ${error.message}`);
            process.exitCode = 1;
        }
    }
}

try {
    browser = await chromium.launch();
    await Promise.all(Array.from({ length: parallelPages }, captureNextShots));
} finally {
    demo.stop();
    await browser?.close();
}
