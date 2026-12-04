import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

/**
 * axe für die sechs Seiten aus 12.6, im hellen und (O-07) im dunklen Modus.
 * Erwartet 0 Verstöße mit impact serious/critical.
 */
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];

async function seriousViolations(page: Page) {
    // Erst messen, wenn nichts mehr ein- oder ausblendet: Ein Toast mitten im Ein- oder Ausblenden ist
    // halb durchsichtig, und axe meldet dann einen Kontrastfehler, den es im fertigen Zustand nicht
    // gibt. Toasts schließen sich nach rund 4 s von selbst.
    await expect(page.locator('[data-sonner-toast]')).toHaveCount(0, {
        timeout: 15_000,
    });
    await page.waitForFunction(() =>
        document.getAnimations().every((a) => a.playState !== 'running'),
    );

    const result = await new AxeBuilder({ page }).withTags(TAGS).analyze();

    return result.violations
        .filter((v) => v.impact === 'serious' || v.impact === 'critical')
        .map((v) => ({
            id: v.id,
            impact: v.impact,
            nodes: v.nodes.map((n) => n.target.join(' ')),
        }));
}

for (const colorScheme of ['light', 'dark'] as const) {
    test(`axe ohne serious/critical (${colorScheme})`, async ({ page }) => {
        // sechs axe-Scans plus zwei synchrone Uploads: 30 s reichen auf langsamen Maschinen nicht
        test.setTimeout(90_000);
        await page.emulateMedia({ colorScheme });

        await page.goto('/');
        // O-07: Appearance „System“ folgt prefers-color-scheme
        if (colorScheme === 'dark') {
            await expect(page.locator('html')).toHaveClass(/\bdark\b/);
        } else {
            await expect(page.locator('html')).not.toHaveClass(/\bdark\b/);
        }
        expect(await seriousViolations(page), 'welcome').toEqual([]);

        // Nutzerin mit API, zwei Versionen und einem Consumer aufbauen
        await page.goto('/register');
        await page.getByLabel('Name').fill('A11y Nutzerin');
        await page
            .getByLabel('E-Mail-Adresse')
            .fill(`a11y-${colorScheme}+${Date.now()}@contractlens.test`);
        const password = crypto.randomUUID();
        await page.getByLabel('Passwort', { exact: true }).fill(password);
        await page.getByLabel('Passwort bestätigen').fill(password);
        await page.getByRole('button', { name: 'Konto erstellen' }).click();
        await expect(page).toHaveURL(/\/dashboard$/);
        expect(await seriousViolations(page), 'dashboard').toEqual([]);

        await page.getByRole('link', { name: 'Erste API anlegen' }).click();
        await page.getByLabel('Name').fill('Order Service');
        await page.getByRole('button', { name: 'Anlegen' }).click();

        for (const version of ['v1', 'v2']) {
            await page
                .getByRole('link', { name: 'Version hochladen' })
                .first()
                .click();
            await page.getByLabel('Label').fill(version);
            await page
                .getByLabel('Datei auswählen')
                .setInputFiles(
                    `database/seeders/demo/order-service-${version}.yaml`,
                );
            await page.getByRole('button', { name: 'Hochladen' }).click();
            // E2E nutzt die sync-Queue: Analyse und Vergleich laufen im Upload-Request und brauchen auf langsamen Maschinen > 5 s
            await expect(
                page.getByRole('heading', { level: 1, name: 'Order Service' }),
            ).toBeVisible({ timeout: 20_000 });
        }

        expect(await seriousViolations(page), 'apis/show').toEqual([]);

        await page.getByRole('tab', { name: 'Letzter Vergleich' }).click();
        await page.getByRole('link', { name: 'Vergleich öffnen' }).click();
        await expect(page.getByRole('status').first()).toBeVisible({
            timeout: 20_000,
        });
        expect(await seriousViolations(page), 'comparisons/show').toEqual([]);

        await page.getByRole('link', { name: 'Impact-Matrix' }).click();
        await expect(page.getByText('Noch keine Consumer')).toBeVisible();
        expect(await seriousViolations(page), 'comparisons/impact').toEqual([]);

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
        await expect(
            page.getByRole('tree', { name: 'Nutzung auswählen' }),
        ).toBeVisible();
        expect(await seriousViolations(page), 'consumers/edit').toEqual([]);
    });
}
