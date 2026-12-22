import { test as base, expect } from '@playwright/test';

export { expect };

export const test = base.extend({
    // each worker has its own database (see router.php)
    extraHTTPHeaders: async ({}, use, testInfo) => use({ 'X-Test-Token': String(testInfo.parallelIndex) }),

    freshDatabase: [
        async ({ request }, use) => {
            await request.post('/_reset');
            await use();
        },
        { auto: true },
    ],

    // violations of the Content-Security-Policy header sent by router.php are console errors
    failOnPageErrors: [
        async ({ context, baseURL }, use) => {
            const errors = [];
            context.on('weberror', (webError) => errors.push(`JavaScript error: ${webError.error().message}`));
            // the response listener already reports the resources that fail to load
            context.on('console', (message) => {
                if ('error' === message.type() && !message.text().startsWith('Failed to load resource')) {
                    errors.push(`console: ${message.text()}`);
                }
            });
            context.on('response', (response) => {
                if (response.status() >= 400) {
                    errors.push(`HTTP ${response.status()}: ${response.url()}`);
                }
            });
            await context.route(
                (url) => url.origin !== baseURL,
                (route) => route.abort()
            );
            await use();
            expect(errors).toEqual([]);
        },
        { auto: true },
    ],
});

export const row = (page, name) => page.getByRole('row', { name });
export const actionsOf = (page, name) => row(page, name).getByRole('button', { name: 'Actions' });
