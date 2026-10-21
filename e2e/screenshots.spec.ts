import { execSync } from 'node:child_process';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

/**
 * Screenshots für README/Doku (S-36). Nur manuell, nicht im CI:
 *   npx playwright test e2e/screenshots.spec.ts --project=chromium
 * Baut die Demo-Daten aus 12.5 über die UI auf (v1 → v2, Web-Shop und Mobile-App).
 */
test.skip(!!process.env.CI, 'Screenshots nur lokal');
test.use({ viewport: { width: 1280, height: 800 }, colorScheme: 'light' });
test.setTimeout(120_000);

async function upload(page: Page, version: 'v1' | 'v2') {
    await page.getByRole('link', { name: 'Version hochladen' }).first().click();
    await page.getByLabel('Label').fill(version);
    await page
        .getByLabel('Datei auswählen')
        .setInputFiles(`database/seeders/demo/order-service-${version}.yaml`);
    await page.getByRole('button', { name: 'Hochladen' }).click();
    await expect(
        page.getByRole('heading', { level: 1, name: 'Order Service' }),
    ).toBeVisible();
}

async function consumer(
    page: Page,
    name: string,
    select: (tree: ReturnType<Page['getByRole']>) => Promise<void>,
) {
    await page.getByRole('button', { name: 'Consumer anlegen' }).click();
    await page.getByLabel('Name des Consumers').fill(name);
    await page
        .locator('#consumer-form')
        .getByRole('button', { name: 'Consumer anlegen' })
        .click();
    await select(page.getByRole('tree', { name: 'Nutzung auswählen' }));
    await page.getByRole('button', { name: 'Speichern' }).click();
    await expect(page.getByText('Consumer gespeichert.')).toBeVisible();
}

async function toApi(page: Page) {
    await page
        .getByRole('navigation', { name: /Breadcrumb/i })
        .getByRole('link', { name: 'Order Service' })
        .click();
}

async function check(page: Page, item: ReturnType<Page['getByRole']>) {
    await item.focus();
    await page.keyboard.press(' ');
    await expect(item).toHaveAttribute('aria-checked', 'true');
}

async function expand(page: Page, item: ReturnType<Page['getByRole']>) {
    await item.focus();
    await page.keyboard.press('ArrowRight');
    await expect(item).toHaveAttribute('aria-expanded', 'true');
}

test('Screenshots: Dashboard, Diff, Impact-Matrix, Regel-Tests', async ({
    page,
}) => {
    await page.goto('/register');
    await page.getByLabel('Name').fill('Demo');
    await page
        .getByLabel('E-Mail-Adresse')
        .fill(`screens+${Date.now()}@contractlens.test`);
    const password = crypto.randomUUID();
    await page.getByLabel('Passwort', { exact: true }).fill(password);
    await page.getByLabel('Passwort bestätigen').fill(password);
    await page.getByRole('button', { name: 'Konto erstellen' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.getByRole('link', { name: 'Erste API anlegen' }).click();
    await page.getByLabel('Name').fill('Order Service');
    await page.getByLabel('Beschreibung').fill('Bestellungen und Positionen');
    await page.getByRole('button', { name: 'Anlegen' }).click();
    await upload(page, 'v1');

    await consumer(page, 'Web-Shop', async (tree) => {
        await check(
            page,
            tree.getByRole('treeitem', { name: 'GET /orders', exact: true }),
        );
        await check(
            page,
            tree.getByRole('treeitem', { name: 'POST /orders', exact: true }),
        );
    });
    await toApi(page);
    await consumer(page, 'Mobile-App', async (tree) => {
        const op = tree.getByRole('treeitem', {
            name: 'GET /orders/{orderId}',
        });
        await expand(page, op);

        for (const name of ['Responses', '200']) {
            await expand(page, op.getByRole('treeitem', { name, exact: true }));
        }

        await check(
            page,
            op.getByRole('treeitem', { name: 'id', exact: true }),
        );
        await expand(
            page,
            op.getByRole('treeitem', { name: 'items', exact: true }),
        );
        await expand(
            page,
            op.getByRole('treeitem', { name: '[] Elemente', exact: true }),
        );
        await check(
            page,
            op.getByRole('treeitem', { name: 'price', exact: true }),
        );
    });

    await toApi(page);
    await upload(page, 'v2');
    // Toast soll nicht auf den Bildern sein
    await expect(
        page.getByText('Version hochgeladen – Analyse läuft'),
    ).toBeHidden({ timeout: 15_000 });
    await page.getByRole('link', { name: 'Dashboard' }).first().click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(
        page.getByRole('heading', { level: 1, name: 'Deine APIs' }),
    ).toBeVisible();
    await page.screenshot({ path: 'docs/screenshots/dashboard.png' });

    await page.getByRole('link', { name: 'Order Service' }).first().click();
    await expect(
        page.getByRole('heading', { level: 1, name: 'Order Service' }),
    ).toBeVisible();
    await page.getByRole('tab', { name: 'Letzter Vergleich' }).click();
    const comparisonHref = await page
        .getByRole('link', { name: 'Vergleich öffnen' })
        .getAttribute('href');
    await page.goto(comparisonHref ?? '/dashboard');
    await expect(
        page.getByRole('status').filter({ hasText: 'Blockieren' }),
    ).toContainText('2 Breaking Changes betreffen 1 Consumer');
    await page
        .getByRole('button', { name: /Response-Feldtyp geändert/ })
        .click();
    await page.screenshot({ path: 'docs/screenshots/diff.png' });

    await page.getByRole('link', { name: 'Impact-Matrix' }).click();
    await expect(page.getByRole('table')).toBeVisible();
    await page.screenshot({ path: 'docs/screenshots/impact-matrix.png' });

    // Ausgabe der Regel-Suite als Bild (lesbare testdox-Ausgabe)
    // ohne Agent-Variablen (sonst hängt ein Zusatzformat an) und ohne lokalen Pfad
    const env = Object.fromEntries(
        Object.entries(process.env).filter(
            ([key]) => !/^(AI_AGENT|CLAUDE)/.test(key),
        ),
    );
    const output = execSync(
        'php vendor/bin/phpunit --testdox --colors=never --filter DiffEngineFixtureTest',
        { encoding: 'utf8', env },
    )
        .split(process.cwd())
        .join('.');
    await page.setContent(
        `<pre style="margin:0;padding:24px;font:13px/1.45 ui-monospace,Consolas,monospace;background:#0b0b0f;color:#e5e7eb;min-height:100vh"></pre>`,
    );
    await page.locator('pre').evaluate((el, text) => {
        el.textContent = text;
    }, output);
    await page.screenshot({
        path: 'docs/screenshots/rule-tests.png',
        fullPage: true,
    });
});
