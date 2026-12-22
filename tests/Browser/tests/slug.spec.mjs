import { expect, test } from './fixtures.mjs';

test('the slug is generated from its target field until it is unlocked', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const target = page.getByLabel('Text Field');
    const slug = page.locator('[data-ea-slug-field]');
    const lockButton = page.locator('[data-ea-slug-lock-button]');
    await target.fill('Item 1: Áéí & more');
    await expect(slug).toHaveValue('item-1-aei-more');
    await expect(slug).not.toBeEditable();

    await lockButton.click();
    await expect(lockButton).toHaveAttribute('aria-pressed', 'false');
    await slug.fill('custom-slug');
    await target.fill('Item 2');
    await expect(slug).toHaveValue('custom-slug');

    await lockButton.click();
    await expect(slug).toHaveValue('item-2');
    await expect(slug).not.toBeEditable();
});

test('the slug of a saved entity does not change with its target field', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    await page.getByLabel('Text Field').fill('Item 1');
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.endsWith('/new'));
    await page.goto('/admin/field-test-entity/1/edit');
    await page.getByLabel('Text Field').fill('Item 2');
    await expect(page.locator('[data-ea-slug-field]')).toHaveValue('item-1');
});
