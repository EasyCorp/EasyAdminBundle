import { expect, test } from './fixtures.mjs';

const image = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
    'base64'
);
const textFile = (name) => ({ name, mimeType: 'text/plain', buffer: Buffer.from('contents') });

const fieldOf = (page, property) => {
    const field = page.locator('[data-ea-fileupload-field]', {
        has: page.locator(`#FieldTestEntity_${property}_file`),
    });
    const input = field.locator('[data-ea-fileupload-input]');

    return {
        input,
        names: field.locator('.ea-fileupload-card-name'),
        thumbnail: field.locator('.ea-fileupload-card-thumbnail'),
        addButton: field.locator('[data-ea-fileupload-add]'),
        clearAllButton: field.locator('[data-ea-fileupload-clear-all]'),
        deleteButtons: field.locator('[data-ea-fileupload-delete-card]'),
        // the files that the form would submit
        selectedFiles: () => input.evaluate((el) => Array.from(el.files, (file) => file.name)),
    };
};

test('a single file can be selected and removed', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const field = fieldOf(page, 'fileField');
    const fileChooser = page.waitForEvent('filechooser');
    await field.addButton.click();
    await (await fileChooser).setFiles(textFile('file1.txt'));
    await expect(field.names).toHaveText(['file1.txt']);
    await expect(field.addButton).toBeHidden();

    await field.deleteButtons.click();
    await expect(field.names).toHaveCount(0);
    await expect(field.addButton).toBeVisible();
    expect(await field.selectedFiles()).toEqual([]);
});

test('multiple files are accumulated and can be removed', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const field = fieldOf(page, 'multipleFileField');
    await expect(field.clearAllButton).toBeHidden();
    await field.input.setInputFiles([textFile('file1.txt'), textFile('file2.txt')]);
    await expect(field.names).toHaveText(['file1.txt', 'file2.txt']);
    await field.input.setInputFiles(textFile('file3.txt'));
    await expect(field.names).toHaveText(['file1.txt', 'file2.txt', 'file3.txt']);
    expect(await field.selectedFiles()).toEqual(['file1.txt', 'file2.txt', 'file3.txt']);

    await field.deleteButtons.nth(1).click();
    await expect(field.names).toHaveText(['file1.txt', 'file3.txt']);
    expect(await field.selectedFiles()).toEqual(['file1.txt', 'file3.txt']);

    await field.clearAllButton.click();
    await expect(field.names).toHaveCount(0);
    await expect(field.clearAllButton).toBeHidden();
    expect(await field.selectedFiles()).toEqual([]);
});

test('after removing several files, the other ones are submitted', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const field = fieldOf(page, 'multipleFileField');
    await field.input.setInputFiles([textFile('file1.txt'), textFile('file2.txt'), textFile('file3.txt')]);
    await field.deleteButtons.first().click();
    await field.deleteButtons.first().click();
    await expect(field.names).toHaveText(['file3.txt']);
    expect(await field.selectedFiles()).toEqual(['file3.txt']);
});

test('after removing the first and the last files, the middle one is submitted', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const field = fieldOf(page, 'multipleFileField');
    await field.input.setInputFiles([textFile('file1.txt'), textFile('file2.txt'), textFile('file3.txt')]);
    await field.deleteButtons.first().click();
    await field.deleteButtons.last().click();
    await expect(field.names).toHaveText(['file2.txt']);
    expect(await field.selectedFiles()).toEqual(['file2.txt']);
});

test('the selected images are previewed', async ({ page }) => {
    await page.goto('/admin/field-test-entity/new');
    const field = fieldOf(page, 'imageField');
    await field.input.setInputFiles({ name: 'image1.png', mimeType: 'image/png', buffer: image });
    await expect(field.names).toHaveText(['image1.png']);
    await expect.poll(() => field.thumbnail.evaluate((el) => el.naturalWidth)).toBe(1);
});
