import { actionsOf, expect, row, test } from './fixtures.mjs';

test('the delete action of a dropdown deletes the row without confirmation', async ({ page }) => {
    await page.goto('/admin/delete-without-confirmation');
    await actionsOf(page, 'Category 10').click();
    await row(page, 'Category 10').getByRole('link', { name: 'Delete', exact: true }).click();
    await expect(row(page, 'Category 10')).toHaveCount(0);
    await expect(row(page, 'Category 11')).toHaveCount(1);
});

test('an inlined delete action deletes the row without confirmation', async ({ page }) => {
    await page.goto('/admin/delete-without-confirmation-inline');
    await row(page, 'Category 10').getByRole('button', { name: 'Delete', exact: true }).click();
    await expect(row(page, 'Category 10')).toHaveCount(0);
    await expect(row(page, 'Category 11')).toHaveCount(1);
});

test('the delete action of the detail page deletes the entity without confirmation', async ({ page }) => {
    await page.goto('/admin/delete-without-confirmation/10');
    await page.getByRole('button', { name: 'Delete', exact: true }).click();
    await expect(page).toHaveURL(/\/delete-without-confirmation$/);
    await expect(row(page, 'Category 11')).toHaveCount(1);
    await expect(row(page, 'Category 10')).toHaveCount(0);
});

test('a delete action that links to another action opens it', async ({ page }) => {
    await page.goto('/admin/custom-delete-link/10/edit');
    await page.getByRole('button', { name: 'Delete', exact: true }).click();
    await expect(page).toHaveURL(/\/custom-delete-link\/10\/soft-delete$/);
    await expect(page.getByText('Soft deleted')).toBeVisible();
});
