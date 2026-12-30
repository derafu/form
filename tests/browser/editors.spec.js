import {expect, test} from '@playwright/test';

/**
 * The editors in the rows of a collection (the example of the editors): a row
 * that is added has its editors, what is written in them is sent, a row that
 * is removed leaves nothing of its editors in the page, and the dialogs of the
 * HTML editor are not in the form, so their controls are not sent.
 */

/** Opens the tab of the collection of the example of the editors. */
async function collection(page) {
    await page.goto('/editors');
    await page.waitForLoadState('networkidle');
    await page.getByRole('tab', {name: 'In a collection'}).click();

    return page.locator('.derafu-form-collection-widget[data-collection="sections"]');
}

/** The rows of the collection. */
function rows(widget) {
    return widget.locator('.derafu-form-collection-rows > .derafu-form-collection-row');
}

test('a row that is added to a collection has its editors, and what is written is sent', async ({page}) => {
    const widget = await collection(page);
    await widget.locator('.derafu-form-collection-add').click();
    const added = rows(widget).nth(1);

    await expect(added.locator('.note-editor')).toHaveCount(1);
    await expect(added.locator('.jsoneditor')).toHaveCount(1);

    await added.locator('.note-editable').click();
    await page.keyboard.type('New section');

    // The JSON editor shows the code of the JSON.
    await added.locator('.jsoneditor .ace_content').click();
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type('{"visible": false}');

    const request = page.waitForRequest(request => request.method() === 'POST');
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);
    expect((await request).postData()).not.toMatch(/(^|&)files(%5B%5D)?=/);

    const data = JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
        .locator('xpath=following-sibling::pre[1]')
        .textContent());
    expect(data.sections).toEqual([
        {body: '<p>The first section.</p>', settings: {visible: true}},
        {body: '<p>New section</p>', settings: {visible: false}},
    ]);
});

test('a row that is removed from a collection leaves nothing of its editors', async ({page}) => {
    const widget = await collection(page);
    const dialogs = page.locator('.note-modal');
    const editors = page.locator('.note-editor');
    const before = {dialogs: await dialogs.count(), editors: await editors.count()};

    await widget.locator('.derafu-form-collection-add').click();
    await expect(editors).toHaveCount(before.editors + 1);
    expect(await dialogs.count()).toBeGreaterThan(before.dialogs);

    await rows(widget).nth(1).locator('.derafu-form-collection-remove').click();
    await expect(editors).toHaveCount(before.editors);
    await expect(dialogs).toHaveCount(before.dialogs);
});

test('the dialogs of the HTML editor are not in the form', async ({page}) => {
    await collection(page);

    expect(await page.locator('.note-modal').count()).toBeGreaterThan(0);
    await expect(page.locator('form .note-modal')).toHaveCount(0);
    await expect(page.locator('form input[type="file"]')).toHaveCount(0);
});

test('an HTML editor on a field of one line writes in the field what is written', async ({page}) => {
    await page.goto('/editors');
    await page.waitForLoadState('networkidle');

    // Summernote writes in a textarea by itself, not in an input: the script of
    // the editor does it. The field comes in a row that is added.
    await page.evaluate(() => {
        const row = document.createElement('div');
        row.id = 'one-line';
        row.innerHTML = '<input type="text" name="one_line" class="form-control derafu-form-html-editor">';
        document.querySelector('form').prepend(row);
        row.dispatchEvent(new CustomEvent('derafu-form:row-added', {bubbles: true}));
    });
    await page.locator('#one-line .note-editable').click();
    await page.keyboard.type('Hello');

    await expect(page.locator('[name="one_line"]')).toHaveValue('<p>Hello</p>');
});
