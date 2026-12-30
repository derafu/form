import {expect, test} from '@playwright/test';

/**
 * The fields of checkboxes with a search and a box that checks all (the example
 * of the checkboxes, and the form `checkboxes_in_rules` of
 * `tests/fixtures/browser/`). The search filters the options by their label,
 * without minding upper case nor accents, with every word that is written; the
 * options that do not match are hidden but still sent, and so are the groups
 * without a visible option. The box that checks all (and the one of each group)
 * changes the visible options that are enabled, and shows whether all, some or
 * none of them are checked. The count says how many are checked of all.
 */

/** Opens a tab of the example of the checkboxes. */
async function example(page, tab) {
    await page.goto('/checkboxes');
    await page.waitForLoadState('networkidle');
    await page.getByRole('tab', {name: tab}).click();
}

/** The parts of a field of checkboxes. */
function field(page, name) {
    const widget = page.locator(`.derafu-form-checkboxes-widget[data-name="${name}"]`);

    return {
        widget,
        search: widget.locator('.derafu-form-checkboxes-search'),
        all: widget.locator('.derafu-form-checkboxes-all'),
        count: widget.locator('.derafu-form-checkboxes-count'),
        empty: widget.locator('.derafu-form-checkboxes-empty'),
        group: label => widget.locator('.derafu-form-checkboxes-group').filter({has: page.locator('legend', {hasText: label})}),
        visible: () => widget.locator('.form-check:visible input[name]').evaluateAll(options => options.map(option => option.labels[0].textContent.trim())),
        checked: () => widget.locator('input[name]:checked').evaluateAll(options => options.map(option => option.value)),
    };
}

/** Whether a box that checks all is half checked. */
function indeterminate(box) {
    return box.evaluate(input => input.indeterminate);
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

test('the search filters the options by every word, without minding upper case nor accents', async ({page}) => {
    await example(page, 'One list');
    const countries = field(page, 'countries');

    await countries.search.fill('COTE');
    expect(await countries.visible()).toEqual(["Côte d'Ivoire"]);

    await countries.search.fill('united king');
    expect(await countries.visible()).toEqual(['United Kingdom']);

    await countries.search.fill('xyz');
    expect(await countries.visible()).toEqual([]);
    await expect(countries.empty).toBeVisible();

    await countries.search.press('Escape');
    await expect(countries.search).toHaveValue('');
    expect((await countries.visible()).length).toBe(39);
    await expect(countries.empty).toBeHidden();
});

test('Enter in the search does not send the form', async ({page}) => {
    await example(page, 'One list');
    const countries = field(page, 'countries');

    await countries.search.fill('chi');
    await countries.search.press('Enter');

    await expect(page.locator('h2', {hasText: /^Processed data$/})).toHaveCount(0);
    expect(await countries.visible()).toEqual(['Chile', 'China']);
});

test('the box that checks all shows the state of the options and the count says how many are checked', async ({page}) => {
    await example(page, 'One list');
    const countries = field(page, 'countries');

    await expect(countries.count).toHaveText('2/39');
    expect(await indeterminate(countries.all)).toBe(true);

    await countries.all.check();
    await expect(countries.count).toHaveText('39/39');
    expect(await indeterminate(countries.all)).toBe(false);

    await countries.all.uncheck();
    await expect(countries.count).toHaveText('0/39');
    expect(await countries.checked()).toEqual([]);
});

test('the box that checks all changes only the visible options, and the hidden ones that are checked are sent', async ({page}) => {
    await example(page, 'One list');
    const countries = field(page, 'countries');

    await countries.search.fill('united');
    expect(await indeterminate(countries.all)).toBe(false);
    await expect(countries.all).not.toBeChecked();
    await countries.all.check();

    expect(await countries.checked()).toEqual(['chile', 'peru', 'united_kingdom', 'united_states']);
    await expect(countries.count).toHaveText('4/39');

    await countries.search.fill('');
    expect(await indeterminate(countries.all)).toBe(true);
    expect((await send(page)).countries).toEqual(['chile', 'peru', 'united_kingdom', 'united_states']);
});

test('the search of a field in groups filters every group and hides the groups without a match', async ({page}) => {
    await example(page, 'In groups');
    const permissions = field(page, 'permissions');

    await permissions.search.fill('webhooks');

    await expect(permissions.group('Notifications')).toBeVisible();
    await expect(permissions.group('Apps')).toBeHidden();
    await expect(permissions.group('Identity')).toBeHidden();
    expect(await permissions.visible()).toEqual([
        'Audit the webhooks of an organization (notifications.webhooks.audit)',
        'Manage the webhooks of an organization (notifications.webhooks.manage)',
        'Manage the webhooks of a resource (notifications.resource.webhooks.manage)',
    ]);
});

test('the box of a group checks the options of its group only', async ({page}) => {
    await example(page, 'In groups');
    const permissions = field(page, 'permissions');
    const apps = permissions.group('Apps').locator('.derafu-form-checkboxes-group-all');

    expect(await indeterminate(apps)).toBe(true);
    await apps.check();

    expect(await permissions.checked()).toEqual([
        'apps.organization.manage', 'apps.organization.view', 'apps.resource.manage', 'apps.resource.view',
        'identity.members.view', 'identity.roles.view',
    ]);
    await expect(apps).toBeChecked();
    expect(await indeterminate(permissions.all)).toBe(true);
    await expect(permissions.count).toHaveText('6/20');

    await permissions.all.check();
    await expect(permissions.group('Billing').locator('.derafu-form-checkboxes-group-all')).toBeChecked();
    await expect(permissions.count).toHaveText('20/20');
});

test('each field in its card has its own search, from its number of options, and its own box', async ({page}) => {
    await example(page, 'In cards');

    await expect(field(page, 'permissions_apps').search).toHaveCount(0);
    await expect(field(page, 'permissions_identity').search).toBeVisible();

    const billing = field(page, 'permissions_billing');
    await billing.all.check();
    expect(await billing.checked()).toEqual(['billing.invoices.issue', 'billing.invoices.view', 'billing.configuration.edit']);
    expect(await field(page, 'permissions_notifications').checked()).toEqual(['notifications.resource.webhooks.manage']);
});

test('the reset of the form clears the search and gives the boxes the state of the options', async ({page}) => {
    await example(page, 'One list');
    const countries = field(page, 'countries');

    await countries.search.fill('united');
    await countries.all.check();
    await page.locator('form').evaluate(form => form.reset());

    await expect(countries.search).toHaveValue('');
    // The script waits for the reset to give the controls their values.
    await expect(countries.widget.locator('.form-check:visible input[name]')).toHaveCount(39);
    await expect(countries.count).toHaveText('2/39');
    expect(await indeterminate(countries.all)).toBe(true);
});

test('a rule that disables the field disables its search and its box too', async ({page}) => {
    await page.goto('/browser/checkboxes_in_rules');
    await page.waitForLoadState('networkidle');
    const langs = field(page, 'langs');

    await expect(langs.search).toBeDisabled();
    await expect(langs.all).toBeDisabled();

    await page.getByLabel('Active').check();
    await expect(langs.search).toBeEnabled();
    await langs.all.check();
    expect(await langs.checked()).toEqual(['php', 'js', 'go']);
});

test('a rule that depends on the field follows what its boxes check', async ({page}) => {
    await page.goto('/browser/checkboxes_in_rules');
    await page.waitForLoadState('networkidle');
    const stack = field(page, 'stack');
    const notes = page.locator('[name="notes"]');

    const server = stack.group('Server').locator('.derafu-form-checkboxes-group-all');

    await expect(notes).toBeHidden();
    await server.check();
    await expect(notes).toBeVisible();
    await server.uncheck();
    await expect(notes).toBeHidden();
});

test('the field of a row that is added to a collection filters and checks too', async ({page}) => {
    await page.goto('/browser/checkboxes_in_rules');
    await page.waitForLoadState('networkidle');

    await page.locator('.derafu-form-collection-add').click();
    const tags = field(page, 'rows[0][tags]');

    await tags.search.fill('re');
    expect(await tags.visible()).toEqual(['Red', 'Green']);
    await tags.all.check();
    expect(await tags.checked()).toEqual(['red', 'green']);
    await expect(tags.count).toHaveText('2/3');
});
