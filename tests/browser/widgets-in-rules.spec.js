import {expect, test} from '@playwright/test';

/**
 * The widgets that draw more than one control inside an element with a rule
 * (the form `widgets_in_rules` of `tests/fixtures/browser/`): while the rule of
 * the element is not active, no control of a widget is checked nor sent, not
 * even the ones that are added later, nor can it be edited (the editors); the
 * state of a widget of its own (the maximum of a field of chips) is kept. A
 * rule that depends on a field of chips follows its chips.
 */

/** Opens the form, with the group not enabled (the box is not checked). */
async function open(page) {
    await page.goto('/browser/widgets_in_rules');
    await page.waitForLoadState('networkidle');
}

/** The group whose rule enables it when the box is checked. */
function group(page) {
    return page.locator('[data-rule]').filter({hasText: 'Enabled when the box is checked'});
}

/** The controls of the group that the browser does not see as disabled. */
function enabledControls(page) {
    return group(page).evaluate(element => [...element.querySelectorAll('input, select, textarea, button')]
        .filter(control => !control.matches(':disabled'))
        .map(control => control.name || control.className));
}

/** The input of a field of chips. */
function chipsInput(page, name) {
    return page.locator(`.derafu-form-chips-widget[data-name="${name}"] .derafu-form-chips-input`);
}

/**
 * The text of the code of a JSON editor, from its editor of code (Ace), which
 * has it as soon as a key is pressed: what is drawn comes later.
 */
function codeOf(json) {
    return json.locator('.ace_editor').evaluate(editor => editor.env.editor.getValue());
}

/** The processed data that the server gives back. */
async function processed(page) {
    return JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
        .locator('xpath=following-sibling::pre[1]')
        .textContent());
}

test('no control of a widget in an element whose rule is not active is checked nor sent', async ({page}) => {
    await open(page);
    expect(await enabledControls(page)).toEqual([]);

    // The second item has no name, which is required: the browser does not
    // check it, and sends the form.
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[type="submit"]:not([formnovalidate])').click(),
    ]);
    expect(await processed(page)).toEqual({active: false});
});

test('the controls of a widget follow the rule of the element that contains it', async ({page}) => {
    await open(page);
    const active = page.locator('[name="active"]');

    await active.check();
    expect(await enabledControls(page)).not.toEqual([]);
    await expect(page.locator('[name="items[0][name]"]')).toBeEnabled();

    await active.uncheck();
    expect(await enabledControls(page)).toEqual([]);
});

test('a row that is added to a collection inside an element with a rule follows the rule', async ({page}) => {
    await open(page);
    const active = page.locator('[name="active"]');
    const add = page.locator('.derafu-form-collection-widget[data-collection="items"] .derafu-form-collection-add');

    await expect(add).toBeDisabled();
    await active.check();
    await add.click();
    const added = page.locator('[name="items[2][name]"]');
    await expect(added).toBeEnabled();

    await active.uncheck();
    await expect(added).toBeDisabled();
    await expect(add).toBeDisabled();
});

test('a field of chips at its maximum keeps its input disabled when the element is enabled', async ({page}) => {
    await open(page);
    await page.locator('[name="active"]').check();

    await expect(chipsInput(page, 'tags')).toBeEnabled();
    await expect(chipsInput(page, 'one')).toBeDisabled();

    await page.locator('.derafu-form-chips-widget[data-name="one"] .derafu-form-chip button').click();
    await expect(chipsInput(page, 'one')).toBeEnabled();
});

test('a rule that depends on a field of chips follows its chips', async ({page}) => {
    await open(page);
    await page.locator('[name="active"]').check();
    const secret = page.locator('[name="secret"]');
    await expect(secret).toBeHidden();

    await chipsInput(page, 'tags').fill('x');
    await chipsInput(page, 'tags').press('Enter');
    await expect(secret).toBeVisible();
    await expect(secret).toBeEnabled();

    await chipsInput(page, 'tags').press('Backspace');
    await expect(secret).toBeHidden();
    await expect(secret).toBeDisabled();
});

test('the editors of a field that is disabled can not be edited', async ({page}) => {
    await open(page);
    const html = group(page).locator('.note-editable');
    const json = group(page).locator('.jsoneditor');
    const settings = page.locator('[name="settings"]');

    await expect(html).toHaveAttribute('contenteditable', 'false');
    await expect(json.locator('.jsoneditor-menu')).toHaveCount(0);
    const before = await settings.inputValue();
    const code = await codeOf(json);
    await json.locator('.ace_content').click({force: true});
    await page.keyboard.type('zzz');
    expect(await codeOf(json)).toBe(code);

    await page.locator('[name="active"]').check();
    await expect(html).toHaveAttribute('contenteditable', 'true');
    await expect(json.locator('.jsoneditor-menu')).toHaveCount(1);
    await expect(json.locator('.ace_content')).toContainText('"k"');
    expect(await settings.inputValue()).toBe(before);

    await json.locator('.ace_content').click();
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type('{"k": 2}');
    await html.click();
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type('Written');

    await page.locator('[name="items[1][name]"]').fill('second');
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);
    const data = await processed(page);
    expect(data.body).toBe('<p>Written</p>');
    expect(data.settings).toEqual({k: 2});
});

test('the JSON editor keeps its mode, and in the tree it can not be edited while its field is disabled', async ({page}) => {
    await open(page);
    const active = page.locator('[name="active"]');
    const json = group(page).locator('.jsoneditor');
    const editable = json.locator('.jsoneditor-tree [contenteditable="true"]');

    await active.check();
    await json.locator('button.jsoneditor-modes').click();
    await page.locator('.jsoneditor-contextmenu button', {hasText: 'Tree'}).click();
    await expect(editable.first()).toBeVisible();

    await active.uncheck();
    await expect(json.locator('.jsoneditor-field', {hasText: 'k'})).toHaveCount(1);
    await expect(editable).toHaveCount(0);

    await active.check();
    await expect(editable.first()).toBeVisible();
});

test('the editors follow a field that is disabled by its own attribute', async ({page}) => {
    await open(page);
    await page.locator('[name="active"]').check();
    const html = group(page).locator('.note-editable');
    const json = group(page).locator('.jsoneditor');

    await page.locator('[name="body"]').evaluate(field => { field.disabled = true; });
    await page.locator('[name="settings"]').evaluate(field => { field.disabled = true; });
    await expect(html).toHaveAttribute('contenteditable', 'false');
    await expect(json.locator('.jsoneditor-menu')).toHaveCount(0);
    const code = await codeOf(json);
    await json.locator('.ace_content').click();
    await page.keyboard.type('zzz');
    expect(await codeOf(json)).toBe(code);

    await page.locator('[name="body"]').evaluate(field => { field.disabled = false; });
    await expect(html).toHaveAttribute('contenteditable', 'true');
});
