import {expect, test} from '@playwright/test';

/**
 * The fields of chips (the example of the chips): a chip is added with Enter or
 * with a comma, and when a text is pasted each part between commas or lines is
 * a chip; the text that is left in the input when the form is sent is a chip
 * too. A text that is empty, that is already in the field or that is over its
 * maximum is not added, and Backspace in the empty input removes the last chip.
 * The button of each chip says which chip it removes.
 * The input is required while a field that requires chips has none, and it is
 * disabled while the field has its maximum.
 */

/** Opens the example of the chips. */
async function chips(page) {
    await page.goto('/chips');
    await page.waitForLoadState('networkidle');
}

/** The field of chips of a field of the form. */
function field(page, name) {
    const widget = page.locator(`.derafu-form-chips-widget[data-name="${name}"]`);

    return {
        input: widget.locator('.derafu-form-chips-input'),
        chips: widget.locator('.derafu-form-chip-text'),
    };
}

/** Sends the form without the validation of the browser and gives the processed data. */
async function send(page) {
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);

    return JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
        .locator('xpath=following-sibling::pre[1]')
        .textContent());
}

test('a chip is added with Enter and with a comma', async ({page}) => {
    await chips(page);
    const tags = field(page, 'tags');

    await tags.input.fill('vue');
    await tags.input.press('Enter');
    await tags.input.pressSequentially(' react ,');

    await expect(tags.chips).toHaveText(['php', 'json', 'forms', 'vue', 'react']);
    await expect(tags.input).toHaveValue('');
    expect((await send(page)).tags).toEqual(['php', 'json', 'forms', 'vue', 'react']);
});

test('each part of a text that is pasted is a chip', async ({page}) => {
    await chips(page);
    const tags = field(page, 'tags');

    await tags.input.evaluate(input => {
        const data = new DataTransfer();
        data.setData('text', 'vue, react\nangular,,');
        input.dispatchEvent(new ClipboardEvent('paste', {clipboardData: data, bubbles: true, cancelable: true}));
    });

    await expect(tags.chips).toHaveText(['php', 'json', 'forms', 'vue', 'react', 'angular']);
});

test('the parts of a text that is pasted over the maximum are not added', async ({page}) => {
    await chips(page);
    const keywords = field(page, 'keywords');

    await keywords.input.evaluate(input => {
        const data = new DataTransfer();
        data.setData('text', 'a,b,c,d,e');
        input.dispatchEvent(new ClipboardEvent('paste', {clipboardData: data, bubbles: true, cancelable: true}));
    });

    await expect(keywords.chips).toHaveText(['schema', 'validation', 'a', 'b', 'c']);
});

test('the text that is left in the input is a chip when the form is sent', async ({page}) => {
    await chips(page);
    await field(page, 'topics').input.fill('  pending  ');

    expect((await send(page)).topics).toEqual(['forms', 'pending']);
});

test('a chip that is empty, repeated or over the maximum is not added', async ({page}) => {
    await chips(page);
    const keywords = field(page, 'keywords');

    for (const text of ['   ', 'schema', 'one', 'two', 'three']) {
        await keywords.input.fill(text);
        await keywords.input.press('Enter');
    }
    await expect(keywords.chips).toHaveText(['schema', 'validation', 'one', 'two', 'three']);

    // The field has its maximum (5): the input is disabled.
    await expect(keywords.input).toBeDisabled();
});

test('Backspace in the empty input removes the last chip', async ({page}) => {
    await chips(page);
    const tags = field(page, 'tags');

    await tags.input.press('Backspace');
    await expect(tags.chips).toHaveText(['php', 'json']);

    await tags.input.fill('x');
    await tags.input.press('Backspace');
    await expect(tags.chips).toHaveText(['php', 'json']);
});

test('the button of each chip says which chip it removes', async ({page}) => {
    await chips(page);
    const widget = page.locator('.derafu-form-chips-widget[data-name="tags"]');
    const tags = field(page, 'tags');

    await tags.input.fill('vue');
    await tags.input.press('Enter');
    await tags.input.fill('$& c#');
    await tags.input.press('Enter');

    const buttons = widget.getByRole('button');
    const names = ['Remove php', 'Remove json', 'Remove forms', 'Remove vue', 'Remove $& c#'];
    await expect(buttons).toHaveCount(names.length);
    for (const [index, name] of names.entries()) {
        await expect(buttons.nth(index)).toHaveAccessibleName(name);
    }
    await widget.getByRole('button', {name: 'Remove vue'}).click();
    await expect(tags.chips).toHaveText(['php', 'json', 'forms', '$& c#']);
});

test('the input is required while a field that requires chips has none', async ({page}) => {
    await chips(page);
    const topics = field(page, 'topics');

    await expect(topics.input).not.toHaveAttribute('required');
    await topics.input.press('Backspace');
    await expect(topics.chips).toHaveCount(0);
    await expect(topics.input).toHaveAttribute('required');

    await topics.input.fill('forms');
    await topics.input.press('Enter');
    await expect(topics.input).not.toHaveAttribute('required');
});
