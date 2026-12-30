import {expect, test} from '@playwright/test';

/**
 * The first control that is not valid is shown even when it is in a tab that
 * is not open (the example of the configuration has a required file in one):
 * when the browser blocks the submit, and when the server draws the form with
 * its errors.
 */

/** The name of the first control of the form that the browser does not accept. */
function firstInvalid(page) {
    return page.locator('form').evaluate(form => [...form.elements]
        .find(element => element.willValidate && !element.validity.valid)?.name ?? null);
}

/** The name of the control that has the focus. */
function focused(page) {
    return page.evaluate(() => document.activeElement?.getAttribute('name') ?? null);
}

test('the control that blocks the submit is shown and focused', async ({page}) => {
    await page.goto('/config');
    await page.waitForLoadState('networkidle');
    const name = await firstInvalid(page);
    expect(name).not.toBeNull();
    const control = page.locator(`form [name="${name}"]`);
    await expect(control).toBeHidden();

    await page.locator('form button[type="submit"]:not([formnovalidate])').click();

    await expect(control).toBeVisible();
    await expect.poll(() => focused(page)).toBe(name);
    await expect(page.locator('h2', {hasText: /^Processed data$/})).toHaveCount(0);
});

test('the control that the server marks as not valid is shown and focused', async ({page}) => {
    await page.goto('/config');
    await page.waitForLoadState('networkidle');
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);
    await page.waitForLoadState('networkidle');

    const name = await page.locator('form').evaluate(form => [...form.elements]
        .find(element => element.type !== 'hidden' && element.classList.contains('is-invalid'))?.name ?? null);
    expect(name).not.toBeNull();
    await expect(page.locator(`form [name="${name}"]`)).toBeVisible();
    await expect.poll(() => focused(page)).toBe(name);
});

test('the control in a collapsed group of a tab that is not open is shown and focused', async ({page}) => {
    await page.goto('/browser/invalid_in_panels');
    await page.waitForLoadState('networkidle');
    const deep = page.locator('[name="deep"]');
    await expect(deep).toBeHidden();

    await page.locator('form button[type="submit"]:not([formnovalidate])').click();

    await expect(deep).toBeVisible();
    await expect.poll(() => focused(page)).toBe('deep');
    await expect(page.locator('h2', {hasText: /^Processed data$/})).toHaveCount(0);
});

test('a required control in a tab that its rule hides does not block the submit', async ({page}) => {
    await page.goto('/browser/invalid_in_panels');
    await page.waitForLoadState('networkidle');
    await page.locator('[name="deep"]').evaluate(field => { field.value = 'x'; });

    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[type="submit"]:not([formnovalidate])').click(),
    ]);
    const data = JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
        .locator('xpath=following-sibling::pre[1]')
        .textContent());
    expect(data).toEqual({show: false, first: 'a', deep: 'x'});
});

test('the control that the server marks in a collapsed group is shown and focused', async ({page}) => {
    await page.goto('/browser/invalid_in_panels');
    await page.waitForLoadState('networkidle');
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);
    await page.waitForLoadState('networkidle');

    await expect(page.locator('[name="deep"]')).toHaveClass(/is-invalid/);
    await expect(page.locator('[name="deep"]')).toBeVisible();
    await expect.poll(() => focused(page)).toBe('deep');
});
