import { expect, row, test } from './fixtures.mjs';

test('nested collection headers only round the corners at their own edges', async ({ page }) => {
    await page.goto('/admin/user-with-nested-collections/2/edit');
    const collections = page.locator('[data-ea-collection-field] [data-ea-collection-field]');
    for (const categories of [collections.first(), collections.last()]) {
        const addButton = categories.locator('.field-collection-add-button');
        await addButton.click();
        await addButton.click();

        const headers = categories.locator('.accordion-header');
        await expect(headers).toHaveCount(3);
        await headers.nth(1).hover();
        await expect(headers.nth(1)).toHaveCSS('border-radius', '0px');
        await expect(categories.locator('.accordion-item').nth(1)).not.toHaveCSS('box-shadow', 'none');
        await expect(headers.first()).not.toHaveCSS('border-top-left-radius', '0px');
        await expect(headers.first()).toHaveCSS('border-bottom-left-radius', '0px');
        await expect(headers.last()).toHaveCSS('border-top-left-radius', '0px');
        await expect(headers.last()).not.toHaveCSS('border-bottom-left-radius', '0px');
    }
});

test('array items can be added and removed', async ({ page }) => {
    await page.goto('/admin/form-layout-tabs/1/edit');
    await page.getByRole('tab', { name: 'Settings' }).click();
    const field = page.locator('[data-ea-collection-field]');
    const inputs = field.locator('.field-collection-item input');
    await expect(inputs).toHaveCount(2);
    await field.locator('.field-collection-add-button').click();
    await inputs.nth(2).fill('Tag 3');
    await field.locator('.field-collection-delete-button').first().click();
    await expect(inputs).toHaveCount(2);
    await page.getByRole('button', { name: 'Save changes', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.endsWith('/edit'));
    await page.goto('/admin/form-layout-tabs/1/edit');
    await page.getByRole('tab', { name: 'Settings' }).click();
    await expect(inputs).toHaveCount(2);
    await expect(inputs.nth(0)).toHaveValue('Tag 2');
    await expect(inputs.nth(1)).toHaveValue('Tag 3');
});

test('the switch of the index page saves the value', async ({ page }) => {
    await page.goto('/admin/category');
    const toggle = row(page, 'Category 01').getByRole('switch').first();
    await expect(toggle).not.toBeChecked();
    const saved = page.waitForResponse((response) => 'PATCH' === response.request().method());
    await toggle.click();
    await saved;
    await page.reload();
    await expect(toggle).toBeChecked();
});

test('a textarea hidden while the page loads fits its text when its tab opens', async ({ page }) => {
    await page.goto('/admin/form-layout-tabs/1/edit');
    const hash = await page.getByRole('tab', { name: 'Contact' }).getAttribute('href');
    // a URL that only changes the hash doesn't load the page again
    await page.goto('about:blank');
    await page.goto(`/admin/form-layout-tabs/1/edit${hash}`);
    await page.getByRole('tab', { name: 'Basic Info' }).click();
    const textarea = page.getByLabel('Description');
    await expect(textarea).toBeVisible();
    await expect.poll(() => textarea.evaluate((el) => el.scrollHeight - el.clientHeight)).toBeLessThanOrEqual(0);
});

test('the text editor saves its content', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const editor = page.locator('trix-editor').first();
    await editor.click();
    await page.keyboard.type('New content');
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await page.waitForURL((url) => !url.pathname.endsWith('/new'));
    await page.goto('/admin/field-test-entity/1/edit');
    await expect(editor).toHaveText('New content');
});

test('the text editor keeps the custom errors of other fields', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const otherField = page.getByLabel('Email Field');
    await otherField.evaluate((el) => el.setCustomValidity('custom'));
    await page.locator('trix-editor').first().click();
    await page.keyboard.type('abc');
    await expect(page.locator('trix-editor').first()).toHaveText('abc');
    expect(await otherField.evaluate((el) => el.validationMessage)).toBe('custom');
});

test('a disabled code editor looks disabled and ignores the keyboard', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new?disabledCodeEditor=1');
    const editor = page.locator('.CodeMirror');
    await editor.click();
    await page.keyboard.type('New content');
    expect(await editor.evaluate((el) => el.CodeMirror.getValue())).toBe('');
    await expect(editor).toHaveCSS('opacity', '0.5');
    await expect(editor.locator('.CodeMirror-lines')).toHaveCSS('cursor', 'not-allowed');
});

test('a disabled code editor with a fixed height can be scrolled', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new?disabledCodeEditor=1');
    const editor = page.locator('.CodeMirror');
    await editor.evaluate((el) => {
        el.style.setProperty('height', '100px', 'important');
        el.CodeMirror.setValue('Line\n'.repeat(50));
    });
    await editor.hover();
    await page.mouse.wheel(0, 60);
    await expect.poll(() => editor.evaluate((el) => el.CodeMirror.getScrollInfo().top)).toBeGreaterThan(0);
});

for (const [locale, message] of [
    ['es', 'Completa este campo'],
    ['pt-BR', 'Preencha este campo'],
    ['sr-RS', 'Попуните ово поље'],
    ['zh-CN', '请填写此字段'],
]) {
    test(`the required error of the text editor is translated to ${locale}`, async ({ page }) => {
        await page.goto('/admin/field-test-entity/new');
        const field = page.locator('.form-widget', { has: page.locator('trix-editor') }).first();
        await expect(field.locator('trix-editor')).toBeVisible();
        await field.locator('textarea.ea-text-editor-content').evaluate((textarea, lang) => {
            document.documentElement.lang = lang;
            textarea.setAttribute('data-ea-trix-is-required', 'true');
            document.dispatchEvent(
                new CustomEvent('ea.form.submit', { cancelable: true, detail: { form: textarea.form } })
            );
        }, locale);
        await expect(field.locator('.form-error-message')).toHaveText(message);
    });
}
