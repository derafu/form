import {expect, test} from '@playwright/test';

/**
 * The value that is shown next to a slider is the value of the slider while it
 * is moved, also in a row that is added to a collection, and it is the value
 * that the form sends.
 */

/** The slider of a field and the value that is shown next to it. */
async function slider(page, name) {
    const input = page.locator(`input[type="range"][name="${name}"]`);
    const id = await input.getAttribute('id');

    return {input, shown: page.locator(`[data-range-value-for="${id}"]`)};
}

test('the value that is shown follows the slider and is the one that is sent', async ({page}) => {
    await page.goto('/error_message');
    await page.waitForLoadState('networkidle');
    const rating = await slider(page, 'rating');

    await expect(rating.input).toHaveValue('5');
    await expect(rating.shown).toHaveText('5');

    await rating.input.focus();
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('ArrowRight');
    await expect(rating.input).toHaveValue('7');
    await expect(rating.shown).toHaveText('7');

    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);
    const data = JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
        .locator('xpath=following-sibling::pre[1]')
        .textContent());
    expect(data.rating).toBe(7);
});

test('the slider of each row of a collection shows its own value', async ({page}) => {
    await page.goto('/collection');
    await page.waitForLoadState('networkidle');
    await page.locator('.derafu-form-collection-widget[data-collection="orderLines"] .derafu-form-collection-add').click();

    const first = await slider(page, 'orderLines[0][discount]');
    const added = await slider(page, 'orderLines[2][discount]');
    await expect(first.shown).toHaveText('10');
    await expect(added.input).toHaveValue('0');
    await expect(added.shown).toHaveText('0');

    await added.input.evaluate(input => {
        input.value = '35';
        input.dispatchEvent(new Event('input', {bubbles: true}));
    });
    await expect(added.shown).toHaveText('35');
    await expect(first.shown).toHaveText('10');
});
