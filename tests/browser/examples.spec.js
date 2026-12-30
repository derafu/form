import {expect, test} from '@playwright/test';
import {readdirSync, readFileSync} from 'node:fs';

/**
 * Every example, drawn with its data and sent without changes, gives back that
 * data: what the form shows is what it sends.
 *
 * An example whose data does not come back as it is says so in `meta.submitted`,
 * with its reason: the errors that it has (`errors`, by path) and the values
 * that its rules change (`data`). A value with errors is not processed, and a
 * field whose rule of the UI schema is not active (its controls are disabled)
 * is not in the processed data.
 */

const directory = new URL('../fixtures/examples/', import.meta.url);
const examples = readdirSync(directory)
    .filter(file => file.endsWith('.json'))
    .sort()
    .map(file => ({
        code: file.replace(/^\d+_/, '').replace(/\.json$/, ''),
        definition: JSON.parse(readFileSync(new URL(file, directory), 'utf8')),
    }));

/**
 * The data as it is processed: a value that is empty (`''` or `[]`) is no value,
 * `null`.
 */
function processed(value) {
    if (value === '' || (Array.isArray(value) && value.length === 0)) {
        return null;
    }
    if (Array.isArray(value)) {
        return value.map(processed);
    }
    if (value !== null && typeof value === 'object') {
        return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, processed(item)]));
    }

    return value;
}

/** The data with the values of `changes` in place of its own. */
function replaced(data, changes) {
    const result = {...data};
    for (const [key, value] of Object.entries(changes)) {
        result[key] = value !== null && typeof value === 'object' && !Array.isArray(value)
            ? replaced(data[key] ?? {}, value)
            : value;
    }

    return result;
}

/** The data without the value of a path (`a.0.b`), and without the objects that are left empty. */
function without(data, path) {
    const [key, ...rest] = path.split('.');
    if (data === null || typeof data !== 'object' || !(key in data)) {
        return data;
    }
    const result = Array.isArray(data) ? [...data] : {...data};
    if (rest.length === 0) {
        delete result[key];
    } else {
        result[key] = without(data[key], rest.join('.'));
        // The server builds an object with the fields that it processed: an
        // object that is left without any is not in the data.
        const value = result[key];
        if (value !== null && typeof value === 'object' && !Array.isArray(value) && Object.keys(value).length === 0) {
            delete result[key];
        }
    }

    return result;
}

/** The path of the value of a control: `a[b][c]` is `a.b.c`. */
function pathOf(name) {
    return name.replace(/\]/g, '').split('[').join('.');
}

/** The text of the block that follows a title of the result. */
async function block(page, title) {
    return page.locator('h2', {hasText: new RegExp(`^${title}$`)})
        .locator('xpath=following-sibling::pre[1]')
        .textContent();
}

for (const {code, definition} of examples) {
    test(`the example "${code}" sends back its data`, async ({page}) => {
        const submitted = definition.meta.submitted ?? {};
        const errors = submitted.errors ?? {};
        const scriptErrors = [];
        page.on('pageerror', error => scriptErrors.push(error.message));

        await page.goto('/' + code);
        await page.waitForLoadState('networkidle');
        expect(scriptErrors, 'errors of JavaScript').toEqual([]);

        const disabled = await page.locator('form').evaluate(form => [...new Set([...form.elements]
            .filter(control => control.matches(':disabled') && control.name !== '')
            .map(control => control.name))]);

        // The browser finds invalid only the fields that the example says.
        const invalid = await page.locator('form').evaluate(form => [...new Set([...form.elements]
            .filter(control => control.willValidate && !control.checkValidity())
            .map(control => control.name))]);
        expect(invalid.map(pathOf).filter(path => !(path in errors)), 'controls that are invalid for the browser')
            .toEqual([]);

        await Promise.all([
            page.waitForEvent('load'),
            page.locator('form button[formnovalidate]').click(),
        ]);

        const result = JSON.parse(await block(page, 'Errors, by path'));
        expect(Array.isArray(result) && result.length === 0 ? {} : result, 'errors, by path').toEqual(errors);
        expect(await page.locator(Object.keys(errors).length === 0 ? '.alert-success' : '.alert-danger').count())
            .toBe(1);

        const data = JSON.parse(await block(page, 'Processed data'));
        let expected = replaced(processed(definition.form.data ?? {}), submitted.data ?? {});
        for (const path of Object.keys(errors)) {
            expected = without(expected, path);
        }
        for (const path of disabled.map(pathOf)) {
            expected = without(expected, path);
            expect(data, `the processed data has no value of "${path}"`).not.toHaveProperty(path.split('.'));
        }
        expect(data).toMatchObject(expected);
        expect(scriptErrors, 'errors of JavaScript').toEqual([]);
    });
}
