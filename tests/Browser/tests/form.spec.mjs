import { expect, test } from './fixtures.mjs';

const collectDialogs = (page) => {
    const dialogs = [];
    page.on('dialog', async (dialog) => {
        dialogs.push(dialog.type());
        await dialog.dismiss();
    });

    return dialogs;
};

test('leaving a form with unsaved changes asks for confirmation', async ({ page }) => {
    await page.goto('/admin/category/new');
    const dialogs = collectDialogs(page);
    // browsers only show this dialog when the user has interacted with the page
    await page.getByLabel('Name').click();
    await page.keyboard.type('Unsaved');
    await page.getByRole('link', { name: 'Blog Posts' }).click({ noWaitAfter: true });
    await expect.poll(() => dialogs).toEqual(['beforeunload']);
    await expect(page).toHaveURL(/\/category\/new$/);
    await expect(page.getByLabel('Name')).toHaveValue('Unsaved');
});

test('leaving a form without changes does not ask for confirmation', async ({ page }) => {
    await page.goto('/admin/category/new');
    const dialogs = collectDialogs(page);
    await page.getByLabel('Name').click();
    await page.getByRole('link', { name: 'Blog Posts' }).click();
    await expect(page).toHaveURL(/\/blog-post$/);
    expect(dialogs).toEqual([]);
});

test('saving a form does not ask for confirmation', async ({ page }) => {
    await page.goto('/admin/category/new');
    const dialogs = collectDialogs(page);
    await page.getByLabel('Name').click();
    await page.keyboard.type('Category 31');
    await page.getByLabel('Slug').fill('category-31');
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/category$/);
    expect(dialogs).toEqual([]);
});

test('submitting a form disables its buttons to not submit it twice', async ({ page }) => {
    await page.goto('/admin/category/new');
    // Playwright can't check a page that is being left, so the browser must not send the form; this
    // listener runs after the ones of the form
    await page.evaluate(() => document.addEventListener('submit', (event) => event.preventDefault()));
    await page.getByLabel('Name').fill('Category 31');
    await page.getByLabel('Slug').fill('category-31');
    const button = page.getByRole('button', { name: 'Create', exact: true });
    await button.click();
    await expect(button).toBeDisabled();
});
