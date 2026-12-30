import {expect, test} from '@playwright/test';

/**
 * The rules of the UI schema follow the fields as they change, in the browser,
 * and the server processes what the browser shows.
 */

/** The data that the server processed. */
async function processed(page) {
    return JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
        .locator('xpath=following-sibling::pre[1]')
        .textContent());
}

test('a field that is shown when a checkbox is checked follows the checkbox', async ({page}) => {
    await page.goto('/config');
    await page.waitForLoadState('networkidle');
    const checkbox = page.locator('[name="digitalSignature[enableNotifications]"]');
    const threshold = page.locator('[name="digitalSignature[notificationThreshold]"]');

    // The checkbox is in a tab that is closed: it is clicked as the visitor
    // does once the tab is open.
    await expect(checkbox).toBeChecked();
    await expect(threshold).toBeEnabled();

    await checkbox.evaluate(element => element.click());
    await expect(threshold).toBeDisabled();

    await checkbox.evaluate(element => element.click());
    await expect(threshold).toBeEnabled();

    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);
    expect((await processed(page)).digitalSignature.notificationThreshold).toBe(30);
});

test('a field that is shown when a checkbox is checked is not sent when it is not', async ({page}) => {
    await page.goto('/config');
    await page.waitForLoadState('networkidle');

    await page.locator('[name="digitalSignature[enableNotifications]"]').evaluate(element => element.click());
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);

    const data = await processed(page);
    expect(data.digitalSignature.enableNotifications).toBe(false);
    expect(data.digitalSignature).not.toHaveProperty('notificationThreshold');
});

/** Opens the example of the rules. */
async function rules(page) {
    await page.goto('/rules');
    await page.waitForLoadState('networkidle');
}

test('the rule of a layout disables its controls without hiding them', async ({page}) => {
    await rules(page);
    const salary = page.locator('[name="sueldo_base"]');
    const bonus = page.locator('[name="gratificacion"]');

    await expect(salary).toBeEnabled();
    await page.selectOption('[name="tipo_contrato"]', 'honorarios');
    await expect(salary).toBeDisabled();
    await expect(bonus).toBeDisabled();
    await expect(salary).toBeVisible();

    await page.selectOption('[name="tipo_contrato"]', 'plazo_fijo');
    await expect(salary).toBeEnabled();
    await expect(bonus).toBeEnabled();
});

test('the rule of a group does not enable a control that its own rule disables', async ({page}) => {
    await rules(page);
    const plan = page.locator('[name="plan_salud"]');

    await page.selectOption('[name="beneficio_medico"]', 'no');
    await expect(plan).toBeHidden();
    await expect(plan).toBeDisabled();

    // The group is shown again, but the control is hidden by its own rule.
    await page.selectOption('[name="tipo_contrato"]', 'honorarios');
    await page.selectOption('[name="beneficio_medico"]', 'si');
    await expect(page.getByRole('heading', {name: 'Detalle del Beneficio'})).toBeVisible();
    await expect(plan).toBeHidden();
    await expect(plan).toBeDisabled();

    await page.selectOption('[name="tipo_contrato"]', 'plazo_fijo');
    await expect(plan).toBeVisible();
    await expect(plan).toBeEnabled();
});

test('the tab of a category follows its rule', async ({page}) => {
    await rules(page);
    const feesTab = page.locator('#honorarios-tab');
    const contactTab = page.locator('#contacto-tab');
    const retention = page.locator('[name="retencion"]');

    // The first tab is hidden, so the second one is open.
    await expect(feesTab).toBeHidden();
    await expect(contactTab).toHaveClass(/active/);
    await expect(page.locator('[name="contacto_emergencia"]')).toBeVisible();
    await expect(retention).toBeDisabled();

    await page.selectOption('[name="tipo_contrato"]', 'honorarios');
    await expect(feesTab).toBeVisible();
    await expect(retention).toBeEnabled();

    // The tab that is open is hidden: the first one that is shown opens.
    await feesTab.click();
    await expect(retention).toBeVisible();
    await page.selectOption('[name="tipo_contrato"]', 'plazo_fijo');
    await expect(feesTab).toBeHidden();
    await expect(contactTab).toHaveClass(/active/);
    await expect(page.locator('[name="contacto_emergencia"]')).toBeVisible();
    await expect(retention).toBeDisabled();
});

test('the server processes what the rules of the elements show', async ({page}) => {
    await rules(page);

    await page.selectOption('[name="tipo_contrato"]', 'honorarios');
    await page.locator('#honorarios-tab').click();
    await page.locator('[name="retencion"]').fill('13.75');
    await Promise.all([
        page.waitForEvent('load'),
        page.locator('form button[formnovalidate]').click(),
    ]);

    const data = await processed(page);
    expect(data.retencion).toBe(13.75);
    expect(data.contacto_emergencia).toBe('Ana Pérez');
    for (const name of ['sueldo_base', 'gratificacion', 'plan_salud']) {
        expect(data).not.toHaveProperty(name);
    }
});

test('a label follows its rule', async ({page}) => {
    await page.goto('/wizard');
    await page.waitForLoadState('networkidle');
    const note = page.locator('label[data-rule]', {hasText: 'Si no tienes tu firma autorizada'});
    const checkbox = page.locator('[name="digitalSignature[hasAuthorizedSignature]"]');

    // The checkbox is not checked: the note is shown (in a step that is not
    // open, so it is checked by its classes).
    await expect(note).not.toHaveClass(/d-none/);
    await checkbox.evaluate(element => element.click());
    await expect(note).toHaveClass(/d-none/);
    await checkbox.evaluate(element => element.click());
    await expect(note).not.toHaveClass(/d-none/);
});
