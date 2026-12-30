import {expect, test} from '@playwright/test';

/**
 * The example of the cascade: the visitor chooses a región, then a provincia,
 * then a comuna, and the script fills each list with the choices of the value
 * that is chosen in the one before it (from the definition in a tab, from the
 * server in the other). The lists always follow the value that the field
 * before them shows, and the three values that are chosen are the ones that
 * the server processes.
 */

const provincias = {
    rm: ['santiago', 'maipo'],
    valpo: ['valparaiso', 'san_antonio'],
    biobio: ['concepcion', 'prov_biobio'],
};

const comunas = {
    santiago: ['santiago', 'providencia', 'las_condes'],
    maipo: ['san_bernardo', 'buin'],
    valparaiso: ['valparaiso', 'vina_del_mar', 'concon'],
    san_antonio: ['san_antonio', 'cartagena'],
    concepcion: ['concepcion', 'talcahuano', 'hualpen'],
    prov_biobio: ['los_angeles', 'nacimiento'],
};

/** The values of the choices of a list, without the empty one of its placeholder. */
async function choices(select) {
    return select.evaluate(element => [...element.options].map(option => option.value).filter(value => value !== ''));
}

/** The choices that a list must have for the value of the list before it. */
function expected(map, value) {
    return value === '' ? [] : map[value];
}

const tabs = [
    {tab: 'Estático', region: 'region', provincia: 'provincia', comuna: 'comuna'},
    {tab: 'AJAX', region: 'region_api', provincia: 'provincia_api', comuna: 'comuna_api'},
];

for (const {tab, region, provincia, comuna} of tabs) {
    test(`the lists of the tab "${tab}" follow the región and the provincia that are chosen`, async ({page}) => {
        await page.goto('/cascade');
        await page.waitForLoadState('networkidle');
        await page.getByRole('tab', {name: tab}).click();
        const regionList = page.locator(`[name="${region}"]`);
        const provinciaList = page.locator(`[name="${provincia}"]`);
        const comunaList = page.locator(`[name="${comuna}"]`);

        // The data of the example: rm, santiago, providencia.
        await expect(provinciaList).toHaveValue('santiago');
        expect(await choices(provinciaList)).toEqual(provincias.rm);
        await expect(comunaList).toHaveValue('providencia');
        expect(await choices(comunaList)).toEqual(comunas.santiago);

        // Another región: its provincias, and the comunas of the provincia
        // that the list shows.
        await regionList.selectOption('valpo');
        await expect.poll(() => choices(provinciaList)).toEqual(provincias.valpo);
        await expect.poll(async () => choices(comunaList))
            .toEqual(expected(comunas, await provinciaList.inputValue()));

        await provinciaList.selectOption('san_antonio');
        await expect.poll(() => choices(comunaList)).toEqual(comunas.san_antonio);
        await comunaList.selectOption('cartagena');

        await Promise.all([
            page.waitForEvent('load'),
            page.locator('form button[formnovalidate]').click(),
        ]);
        const data = JSON.parse(await page.locator('h2', {hasText: /^Processed data$/})
            .locator('xpath=following-sibling::pre[1]')
            .textContent());
        expect(data[region]).toBe('valpo');
        expect(data[provincia]).toBe('san_antonio');
        expect(data[comuna]).toBe('cartagena');
    });
}
