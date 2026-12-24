import { expect, test } from '@playwright/test';

/**
 * E2E-Hauptablauf (12.6, FACT §13): ein test() mit einem test.step() je Punkt 1–11.
 * Selektoren über Rollen und deutsche Texte aus de.ts, keine festen Wartezeiten.
 */
test('Hauptablauf: registrieren, hochladen, Consumer, Vergleich, Impact', async ({
    page,
}) => {
    // elf Schritte mit Registrierung, zwei Uploads und Vergleich: das 30-s-Standardbudget reicht
    // auf langsamen Maschinen (php artisan serve, ein Worker) nicht; die Einzel-Assertions bleiben streng
    test.setTimeout(300_000);
    const errors: string[] = [];
    const foreign: string[] = [];

    // Punkt 11: während des ganzen Tests sammeln
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
    page.on(
        'request',
        (r) =>
            new URL(r.url()).hostname !== '127.0.0.1' && foreign.push(r.url()),
    );

    await test.step('1. Registrieren', async () => {
        await page.goto('/register');
        await page.getByLabel('Name').fill('E2E Nutzerin');
        await page
            .getByLabel('E-Mail-Adresse')
            .fill(`e2e+${Date.now()}@contractlens.test`);
        const password = crypto.randomUUID();
        await page.getByLabel('Passwort', { exact: true }).fill(password);
        await page.getByLabel('Passwort bestätigen').fill(password);
        await page.getByRole('button', { name: 'Konto erstellen' }).click();
        await expect(page).toHaveURL(/\/dashboard$/);
    });

    await test.step('2. Empty State und API anlegen', async () => {
        await expect(page.getByText('Noch keine API angelegt')).toBeVisible();
        await page.getByRole('link', { name: 'Erste API anlegen' }).click();
        await page.getByLabel('Name').fill('Order Service');
        await page.getByRole('button', { name: 'Anlegen' }).click();
        await expect(
            page.getByRole('heading', { level: 1, name: 'Order Service' }),
        ).toBeVisible();
    });

    await test.step('3. Version v1 hochladen', async () => {
        await page
            .getByRole('link', { name: 'Version hochladen' })
            .first()
            .click();
        await page.getByLabel('Label').fill('v1');
        await page
            .getByLabel('Datei auswählen')
            .setInputFiles('database/seeders/demo/order-service-v1.yaml');
        await page.getByRole('button', { name: 'Hochladen' }).click();
        await expect(
            page.getByRole('heading', { level: 1, name: 'Order Service' }),
        ).toBeVisible();
        const timeline = page.getByRole('tabpanel');
        await expect(timeline.getByText('v1', { exact: true })).toBeVisible();
        await expect(timeline.getByText('geparst').first()).toBeVisible();
    });

    await test.step('4. Fehlerfall: kaputtes YAML', async () => {
        await page
            .getByRole('link', { name: 'Version hochladen' })
            .first()
            .click();
        await page.getByLabel('Label').fill('kaputt');
        await page
            .getByLabel('Datei auswählen')
            .setInputFiles('tests/Fixtures/invalid/broken.yaml');
        await page.getByRole('button', { name: 'Hochladen' }).click();
        await expect(page.getByText(/Zeile 4/)).toBeVisible();
    });

    await test.step('5. Consumer anlegen und Nutzung per Tastatur wählen', async () => {
        await page
            .getByRole('navigation', { name: /Breadcrumb/i })
            .getByRole('link', { name: 'Order Service' })
            .click();
        await page.getByRole('button', { name: 'Consumer anlegen' }).click();
        await page.getByLabel('Name des Consumers').fill('Mobile-App');
        await page
            .locator('#consumer-form')
            .getByRole('button', { name: 'Consumer anlegen' })
            .click();

        const tree = page.getByRole('tree', { name: 'Nutzung auswählen' });
        const operation = tree.getByRole('treeitem', {
            name: 'GET /orders/{orderId}',
        });
        await operation.focus();
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowDown');

        for (const name of ['Responses', '200', 'items', '[] Elemente']) {
            const item = operation.getByRole('treeitem', { name, exact: true });
            await item.focus();
            await page.keyboard.press('ArrowRight');
            await expect(item).toHaveAttribute('aria-expanded', 'true');
        }

        const price = operation.getByRole('treeitem', {
            name: 'price',
            exact: true,
        });
        await price.focus();
        await page.keyboard.press(' ');
        await expect(price).toHaveAttribute('aria-checked', 'true');

        await page.getByRole('button', { name: 'Speichern' }).click();
        await expect(page.getByText('Consumer gespeichert.')).toBeVisible();
    });

    await test.step('6. Version v2 hochladen, Vergleich erledigt', async () => {
        await page
            .getByRole('navigation', { name: /Breadcrumb/i })
            .getByRole('link', { name: 'Order Service' })
            .click();
        await page
            .getByRole('link', { name: 'Version hochladen' })
            .first()
            .click();
        await page.getByLabel('Label').fill('v2');
        await page
            .getByLabel('Datei auswählen')
            .setInputFiles('database/seeders/demo/order-service-v2.yaml');
        await page.getByRole('button', { name: 'Hochladen' }).click();
        // Mit fertigem Ergebnis öffnet die API-Seite den Tab „Letzter Vergleich“; der Fortschritt steht unter „Versionen“
        await page.getByRole('tab', { name: 'Versionen' }).click();
        await expect(
            page
                .getByRole('list', { name: 'Fortschritt' })
                .getByRole('listitem')
                .filter({ hasText: 'verglichen' }),
        ).toContainText('erledigt');
    });

    await test.step('7. Vergleich öffnen, Banner „Blockieren“', async () => {
        await page.getByRole('tab', { name: 'Letzter Vergleich' }).click();
        await page.getByRole('link', { name: 'Vergleich öffnen' }).click();
        const banner = page
            .getByRole('status')
            .filter({ hasText: 'Blockieren' });
        await expect(banner).toContainText('Blockieren');
        await expect(banner).toContainText(
            '2 Breaking Changes betreffen 1 Consumer',
        );
    });

    await test.step('8. Filter „Potenziell breaking“ abwählen', async () => {
        // nur die Änderungsliste – die Regel-Auswahl im Filter enthält dieselben Titel
        const list = page.locator('li[id^="change-"]');
        await expect(list.getByText('Enum-Wert neu (Response)')).toBeVisible();
        await page
            .getByRole('group', { name: 'Schweregrad' })
            .getByRole('button', { name: /Potenziell breaking/ })
            .click();
        await expect(list.getByText('Enum-Wert neu (Response)')).toBeHidden();
        await expect(list.getByText('Statuscode entfernt')).toBeHidden();
    });

    await test.step('8b. Suche und Regelfilter (F3)', async () => {
        const list = page.locator('li[id^="change-"]');
        await page
            .getByRole('searchbox', { name: 'Pfad oder Feld suchen' })
            .fill('price');
        await expect(list).toHaveCount(1);
        await expect(page).toHaveURL(/q=price/);
        await page
            .getByRole('searchbox', { name: 'Pfad oder Feld suchen' })
            .fill('');
        await page.getByLabel('Regel').selectOption('R03');
        await expect(list).toHaveCount(1);
        await expect(list.getByText('Pflicht-Parameter neu')).toBeVisible();
        await page.getByLabel('Regel').selectOption('');
    });

    await test.step('9. Impact-Matrix: items[].price betrifft Mobile-App', async () => {
        await page.getByRole('link', { name: 'Impact-Matrix' }).click();
        const row = page
            .getByRole('table')
            .getByRole('row')
            .filter({ hasText: 'items[].price' });
        await expect(row.getByRole('cell').first()).toHaveText(/^betroffen/);
    });

    await test.step('10. 375 px: Listenansicht statt Tabelle', async () => {
        await page.setViewportSize({ width: 375, height: 812 });
        await expect(
            page.getByRole('heading', { name: 'Mobile-App', level: 3 }),
        ).toBeVisible();
        await expect(page.getByRole('table')).toBeHidden();
    });

    await test.step('11. Keine Konsolenfehler, keine fremden Hosts', async () => {
        expect(errors).toEqual([]);
        expect(foreign).toEqual([]);
    });
});
