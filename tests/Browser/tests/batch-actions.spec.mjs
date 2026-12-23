import { expect, row, test } from './fixtures.mjs';

test('the batch actions are only available when some rows are selected', async ({ page }) => {
    await page.goto('/admin/batch-actions');
    const all = page.locator('.form-batch-checkbox-all');
    const batchActions = page.locator('.batch-actions');
    await expect(batchActions).toHaveAttribute('inert');
    await all.check();
    await expect(page.locator('.form-batch-checkbox:not(:checked)')).toHaveCount(0);
    await expect(batchActions).not.toHaveAttribute('inert');
    await row(page, 'Category 02').getByRole('checkbox').uncheck();
    await expect(all).not.toBeChecked();
    await all.check();
    await all.uncheck();
    await expect(page.locator('.form-batch-checkbox:checked')).toHaveCount(0);
    await expect(batchActions).toHaveAttribute('inert');
});

test('Shift + click selects a range of rows and the batch action only changes them', async ({ page }) => {
    await page.goto('/admin/batch-actions');
    await row(page, 'Category 10').getByRole('checkbox').check();
    await row(page, 'Category 13')
        .getByRole('checkbox')
        .click({ modifiers: ['Shift'] });
    await expect(page.locator('.selected-row')).toHaveCount(4);
    await page.locator('.batch-actions').getByRole('button', { name: 'Delete' }).click();
    const modal = page.getByRole('dialog');
    await expect(modal).toContainText('4');
    await modal.locator('.btn-danger').click();
    await expect(row(page, 'Category 10')).toHaveCount(0);
    await expect(row(page, 'Category 13')).toHaveCount(0);
    await expect(row(page, 'Category 14')).toHaveCount(1);
});

test('a row added after loading the page can be selected', async ({ page }) => {
    await page.goto('/admin/batch-actions');
    await page.evaluate(() => {
        const row = document.querySelector('tr[data-id="1"]').cloneNode(true);
        row.dataset.id = '999';
        document.querySelector('tr[data-id="1"]').after(row);
        document.dispatchEvent(new CustomEvent('ea.index.rows-added'));
    });
    await page.locator('tr[data-id="999"] .form-batch-checkbox').check();
    await expect(page.locator('tr[data-id="999"]')).toHaveClass(/selected-row/);
});
