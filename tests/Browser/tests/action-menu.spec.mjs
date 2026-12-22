import { actionsOf, expect, row, test } from './fixtures.mjs';

test('the keyboard opens the menu and moves through its items', async ({ page }) => {
    await page.goto('/admin/entity-actions');
    await actionsOf(page, 'Category 01').focus();
    await page.keyboard.press('Enter');
    const menu = row(page, 'Category 01').locator('.dropdown-menu');
    await expect(menu).toBeVisible();
    const items = menu.locator('.dropdown-item');
    await page.keyboard.press('ArrowDown');
    await expect(items.nth(0)).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(items.nth(1)).toBeFocused();
    await page.keyboard.press('ArrowUp');
    await expect(items.nth(0)).toBeFocused();
});

test('Escape closes the menu from one of its items', async ({ page }) => {
    test.fail(true, 'Known bug: Bootstrap does not find the button of the menu and throws a JavaScript error');
    await page.goto('/admin/entity-actions');
    const toggle = actionsOf(page, 'Category 01');
    await toggle.focus();
    await page.keyboard.press('Enter');
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false', { timeout: 1000 });
    await expect(toggle).toBeFocused();
});

test('the arrow keys open and close submenus', async ({ page }) => {
    await page.goto('/admin/action-groups-entity');
    const cell = page.locator('tr[data-id="1"]');
    await cell.locator('[data-bs-toggle="dropdown"]').first().focus();
    await page.keyboard.press('Enter');
    await page.keyboard.press('ArrowDown');
    const toggle = cell.locator('.dropdown-menu .dropdown-toggle').first();
    await toggle.focus();
    await page.keyboard.press('ArrowRight');
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('ArrowLeft');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(toggle).toBeFocused();
});
