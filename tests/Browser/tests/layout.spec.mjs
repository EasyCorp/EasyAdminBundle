import { expect, test } from './fixtures.mjs';

test('the color scheme is applied and remembered', async ({ page }) => {
    await page.goto('/admin/category');
    await expect(page.locator('body')).toHaveClass(/ea-light-scheme/);
    await page.getByRole('button', { name: 'Settings' }).click();
    await page.locator('[data-ea-color-scheme="dark"]:visible').click();
    await expect(page.locator('body')).toHaveClass(/ea-dark-scheme/);
    await page.reload();
    await expect(page.locator('body')).toHaveClass(/ea-dark-scheme/);
});

test.describe('on a mobile phone', () => {
    test.use({ viewport: { width: 390, height: 800 } });

    test('Escape closes the sidebar', async ({ page }) => {
        await page.goto('/admin/category');
        const toggler = page.locator('#navigation-toggler');
        await toggler.click();
        await expect(page.locator('body')).toHaveClass(/ea-mobile-sidebar-visible/);
        await page.keyboard.press('Escape');
        await expect(page.locator('body')).not.toHaveClass(/ea-mobile-sidebar-visible/);
        await expect(toggler).toBeFocused();
        await expect(page.locator('.modal-backdrop')).toHaveCount(0);
    });
});
