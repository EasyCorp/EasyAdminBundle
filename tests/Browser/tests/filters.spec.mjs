import { expect, test } from './fixtures.mjs';

test('the filters modal filters the results', async ({ page }) => {
    await page.goto('/admin/category');
    await page.locator('.action-filters-button').click();
    const modal = page.getByRole('dialog');
    await modal.getByText('Name', { exact: true }).click();
    await modal.locator('input[type="text"]:visible').fill('Category 05');
    await modal.locator('#modal-apply-button').click();
    await expect(page.locator('tbody tr[data-id]')).toHaveCount(1);
    await expect(page.locator('tbody tr[data-id]')).toContainText('Category 05');
});
