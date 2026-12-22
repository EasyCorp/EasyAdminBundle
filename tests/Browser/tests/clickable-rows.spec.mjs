import { actionsOf, expect, row, test } from './fixtures.mjs';

const nameOf = (page, name) => row(page, name).getByText(name, { exact: true });

// opening a page is asynchronous, so checking the URL right after a click would always pass
const expectToStayInPage = async (page, action) => {
    const url = page.url();
    await action();
    await page.waitForTimeout(500);
    expect(page.url()).toBe(url);
};

test('a click on a row runs its default action', async ({ page }) => {
    await page.goto('/admin/default-row-action');
    await nameOf(page, 'Category 03').click();
    await expect(page).toHaveURL(/\/default-row-action\/3\/edit$/);
});

test('Enter runs the default action of the focused row', async ({ page }) => {
    await page.goto('/admin/default-row-action');
    await row(page, 'Category 03').focus();
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/default-row-action\/3\/edit$/);
});

test('a middle click opens the default action in a new tab', async ({ page, context }) => {
    await page.goto('/admin/default-row-action');
    const newTab = context.waitForEvent('page');
    await nameOf(page, 'Category 03').click({ button: 'middle' });
    await expect(await newTab).toHaveURL(/\/default-row-action\/3\/edit$/);
    await expect(page).toHaveURL(/\/default-row-action$/);
});

test('the controls of a row do not run its default action', async ({ page }) => {
    await page.goto('/admin/default-row-action');
    await expectToStayInPage(page, async () => {
        await actionsOf(page, 'Category 03').click();
        await expect(row(page, 'Category 03').locator('.dropdown-menu')).toBeVisible();
    });
    await page.goto('/admin/default-row-action');
    await expectToStayInPage(page, async () => {
        await row(page, 'Category 03').getByRole('checkbox').check();
        // while there are selected rows, clicking on them must not lose the selection
        await nameOf(page, 'Category 03').click();
    });
});

test('selecting the text of a row does not run its default action', async ({ page }) => {
    await page.goto('/admin/default-row-action');
    const box = await nameOf(page, 'Category 03').boundingBox();
    await expectToStayInPage(page, async () => {
        await page.mouse.move(box.x + 2, box.y + box.height / 2);
        await page.mouse.down();
        await page.mouse.move(box.x + 50, box.y + box.height / 2, { steps: 5 });
        await page.mouse.up();
        expect(await page.evaluate(() => window.getSelection().toString())).not.toBe('');
    });
});

test('rows can require a double click', async ({ page }) => {
    await page.goto('/admin/default-row-action-click-trigger-double');
    await expectToStayInPage(page, () => nameOf(page, 'Category 03').click());
    await nameOf(page, 'Category 03').dblclick();
    await expect(page).toHaveURL(/\/default-row-action-click-trigger-double\/3\/edit$/);
});
