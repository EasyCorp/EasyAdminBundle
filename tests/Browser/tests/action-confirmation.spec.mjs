import { actionsOf, expect, row, test } from './fixtures.mjs';

const clickAction = async (page, rowName, actionName) => {
    await actionsOf(page, rowName).click();
    await row(page, rowName).getByRole('link', { name: actionName, exact: true }).click();
};

test('deleting asks for confirmation and only deletes the confirmed row', async ({ page }) => {
    await page.goto('/admin/category');
    const modal = page.getByRole('dialog');
    await clickAction(page, 'Category 10', 'Delete');
    await expect(modal).toBeVisible();
    await modal.getByRole('button', { name: 'Cancel' }).click();
    await expect(modal).toBeHidden();
    await clickAction(page, 'Category 11', 'Delete');
    await expect(modal).toBeVisible();
    await modal.locator('.btn-danger').click();
    await expect(row(page, 'Category 11')).toHaveCount(0);
    await expect(row(page, 'Category 10')).toHaveCount(1);
});

test('an action rendered as a link opens its URL after confirming it', async ({ page }) => {
    await page.goto('/admin/actions-customization');
    const modal = page.getByRole('dialog');
    await clickAction(page, 'Category 02', 'Action11');
    await expect(modal).toContainText('Visitors will not see this item anymore.');
    await modal.getByRole('button', { name: 'Cancel' }).click();
    await expect(modal).toBeHidden();
    await expect(page).toHaveURL(/\/actions-customization$/);
    await clickAction(page, 'Category 03', 'Action10');
    await expect(modal).toContainText('Are you sure you want to Action10?');
    await expect(modal).not.toContainText('Visitors will not see this item anymore.');
    await modal.getByRole('button', { name: 'Confirm' }).click();
    await expect(page).toHaveURL(/\/actions-customization\/3$/);
});

test('an entity action rendered as a form is submitted after confirming it', async ({ page }) => {
    await page.goto('/admin/confirmation-form-action');
    const modal = page.getByRole('dialog');
    await clickAction(page, 'Category 04', 'Entity Form Action');
    await modal.getByRole('button', { name: 'Cancel' }).click();
    await expect(modal).toBeHidden();
    await clickAction(page, 'Category 05', 'Entity Form Action');
    await expect(modal).toContainText('Run the entity action?');
    await modal.getByRole('button', { name: 'Confirm' }).click();
    await expect(page.getByText('The entity action was run on "Category 05".')).toBeVisible();
});

test('a global action rendered as a form is submitted after confirming it', async ({ page }) => {
    await page.goto('/admin/confirmation-form-action');
    await page.getByRole('button', { name: 'Global Form Action' }).click();
    const modal = page.getByRole('dialog');
    await expect(modal).toContainText('Run the global action?');
    await modal.getByRole('button', { name: 'Confirm' }).click();
    await expect(page.getByText('The global action was run.')).toBeVisible();
});

test('a submit button with confirmation saves the form after confirming it', async ({ page }) => {
    await page.goto('/admin/confirmation-submit-button/1/edit');
    await page.getByLabel('Name').fill('Renamed');
    await page.getByRole('button', { name: 'Save with confirmation' }).click();
    const modal = page.getByRole('dialog');
    await expect(modal).toContainText('Save this item?');
    await modal.getByRole('button', { name: 'Confirm' }).click();
    await page.waitForURL((url) => !url.pathname.endsWith('/edit'));
    await page.goto('/admin/confirmation-submit-button/1/edit');
    await expect(page.getByLabel('Name')).toHaveValue('Renamed');
});
