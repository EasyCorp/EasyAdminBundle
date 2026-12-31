import { expect, test } from './fixtures.mjs';

// getByRole('textbox') isn't used for the search input because it can match a hidden input of TomSelect
test('remote results can be searched and selected', async ({ page }) => {
    await page.goto('/admin/blog-post-with-autocomplete/new');
    const field = page.locator('.ts-wrapper');
    await field.click();
    await expect(field.locator('.option').first()).toBeVisible();
    await field.locator('.dropdown-input').pressSequentially('Category 17', { delay: 20 });
    await expect(field.getByRole('option')).toHaveCount(1);
    await field.getByRole('option').click();
    await expect(field.locator('.item')).toContainText('Category 17');
});

test('a slow old search does not replace the results of the last one', async ({ page }) => {
    let releaseOldSearch;
    const oldSearchIsReleased = new Promise((resolve) => {
        releaseOldSearch = resolve;
    });
    await page.route(/autocomplete/, async (route) => {
        const isOldSearch = 'Category 1' === new URL(route.request().url()).searchParams.get('query');
        const response = await route.fetch();
        if (isOldSearch) {
            await oldSearchIsReleased;
        }
        // the page can cancel the old search
        await route.fulfill({ response }).catch(() => {});
    });
    await page.goto('/admin/blog-post-with-autocomplete/new');
    const field = page.locator('.ts-wrapper');
    await field.click();
    const oldSearch = page.waitForRequest(/query=Category%201(&|$)/);
    await field.locator('.dropdown-input').fill('Category 1');
    await oldSearch;
    await field.locator('.dropdown-input').fill('Category 17');
    await expect(field.getByRole('option')).toHaveCount(1);
    releaseOldSearch();
    // nothing in the page tells that the old results were ignored
    await page.waitForTimeout(500);
    await expect(field.getByRole('option')).toHaveCount(1);
    await expect(field.getByRole('option')).toContainText('Category 17');
});

test('opening the field loads the results at once and typing sends a single request', async ({ page }) => {
    const queries = [];
    page.on('request', (request) => {
        const url = new URL(request.url());
        if (url.pathname.includes('autocomplete') && url.searchParams.has('query')) {
            queries.push(url.searchParams.get('query'));
        }
    });
    await page.clock.install({ time: 0 });
    await page.goto('/admin/blog-post-with-autocomplete/new');
    await page.clock.pauseAt(60_000);
    const field = page.locator('.ts-wrapper');
    await field.click();
    // TomSelect opens the dropdown in a timer without delay
    await page.clock.runFor(10);
    await expect.poll(() => queries).toEqual(['']);
    await expect(field.locator('.option').first()).toBeVisible();

    const search = field.locator('.dropdown-input');
    for (const character of 'Category 17') {
        await search.press(character);
        await page.clock.runFor(50);
    }
    expect(queries).toEqual(['']);
    await page.clock.runFor(1000);
    await expect(field.getByRole('option')).toHaveCount(1);
    await expect(field).not.toHaveClass(/loading/);
    expect(queries).toEqual(['', 'Category 17']);
});

test('the options of a field at the bottom of the page are visible', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const field = page.locator('.ts-wrapper').last();
    await field.click();
    await expect(field.locator('.ts-dropdown')).toBeInViewport({ ratio: 1 });
});
