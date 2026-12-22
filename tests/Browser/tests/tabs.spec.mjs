import { expect, test } from './fixtures.mjs';

const tab = (page, name) => page.getByRole('tab', { name });

test('the selected tab is kept in the URL and in the browser history', async ({ page }) => {
    await page.goto('/admin/form-layout-tabs/1/edit');
    await tab(page, 'Address').click();
    await expect(page.getByLabel('Street')).toBeVisible();
    await page.reload();
    await expect(tab(page, 'Address')).toHaveAttribute('aria-selected', 'true');
    await tab(page, 'Contact').click();
    await expect(page.getByLabel('Email')).toBeVisible();
    await page.goBack();
    await expect(tab(page, 'Address')).toHaveAttribute('aria-selected', 'true');
});

test('the detail page links to the same tab of the edit page', async ({ page }) => {
    await page.goto('/admin/form-layout-tabs/1');
    await tab(page, 'Address').click();
    await page.locator('[data-action-name="edit"]').click();
    await expect(page).toHaveURL(/\/edit#/);
    await expect(tab(page, 'Address')).toHaveAttribute('aria-selected', 'true');
});

test('a link that already has a fragment keeps it when the tab changes', async ({ page }) => {
    // no page of the test apps has this link, so the HTML is changed before the scripts run
    await page.route('**/admin/form-layout-tabs/1', async (route) => {
        const response = await route.fetch();
        const body = (await response.text()).replace(/(href="[^"]*\/form-layout-tabs\/1\/edit)"/, '$1#custom"');
        await route.fulfill({ response, body });
    });
    await page.goto('/admin/form-layout-tabs/1');
    await tab(page, 'Address').click();
    await expect(tab(page, 'Address')).toHaveAttribute('aria-selected', 'true');
    await expect(page.locator('[data-action-name="edit"]')).toHaveAttribute('href', /#custom$/);
});

test('a form with errors opens the tab of the first error', async ({ page }) => {
    await page.goto('/admin/form-layout-validation-errors/new');
    await page.getByLabel('Name').fill('Name 1');
    await page.getByLabel('Email').fill('a@example.com');
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(tab(page, 'Address')).toHaveAttribute('aria-selected', 'true');
    await expect(tab(page, 'Address').locator('.badge-danger')).toBeVisible();
    await expect(page.getByLabel('Street')).toBeVisible();
    await expect(page).toHaveURL(/\/new/);
});
