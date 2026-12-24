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

test('the logo shows a tooltip only when the sidebar is collapsed', async ({ page }) => {
    await page.goto('/admin/category');
    const logo = page.locator('.ea-sidebar').getByRole('link', { name: 'EasyAdmin Tests', exact: true });
    const tooltip = logo.locator('.ea-sidebar-item-tooltip');
    await logo.hover();
    await expect(tooltip).toBeHidden();

    await page.locator('.ea-layout-toggle-sidebar').click();
    await expect(page.locator('body')).toHaveClass(/ea-sidebar-width-compact/);
    await expect(tooltip).toHaveCSS('opacity', '0');
    await logo.hover();
    await expect(tooltip).toHaveText('EasyAdmin Tests');
    await expect(tooltip).toHaveCSS('opacity', '1');
    // it's displayed outside the logo, which hides its overflow in the expanded sidebar
    await expect(tooltip).toBeInViewport({ ratio: 1 });

    await page.mouse.move(600, 600);
    await expect(tooltip).toHaveCSS('opacity', '0');
    await logo.focus();
    await expect(tooltip).toHaveCSS('opacity', '1');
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
