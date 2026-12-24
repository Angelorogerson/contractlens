import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';
import { expectNoHorizontalScroll, seriousViolations } from './axe';

/**
 * Englische Oberfläche: Sprachwahl, Hauptablauf, dazu Seiten, die der deutsche Ablauf nicht besucht
 * (Regeln, Recht, Einstellungen, Status) – jeweils mit axe, am Handy und ohne deutsche Reste.
 */
test.use({ locale: 'en-GB' });

async function expectEnglish(page: Page) {
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    const text = await page.locator('body').innerText();
    expect(
        text.split('\n').filter((line) => /[äöüßÄÖÜ„]/.test(line)),
        `deutsche Reste auf ${page.url()}`,
    ).toEqual([]);
}

async function check(page: Page) {
    await expectEnglish(page);
    expect(await seriousViolations(page), page.url()).toEqual([]);
}

test('öffentliche Seiten: Sprachwahl, axe, Handybreite', async ({ page }) => {
    test.setTimeout(300_000);

    await page.goto('/');
    await check(page);

    const switcher = page.getByRole('group', { name: 'Language' });
    await switcher.getByRole('button', { name: /Deutsch/ }).click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'de');
    await page
        .getByRole('group', { name: 'Sprache' })
        .getByRole('button', { name: /English/ })
        .click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');

    await page.setViewportSize({ width: 375, height: 812 });

    for (const path of [
        '/',
        '/regeln',
        '/impressum',
        '/datenschutz',
        '/login',
        '/register',
        '/gibt-es-nicht',
    ]) {
        await page.goto(path);
        await check(page);
        await expectNoHorizontalScroll(page);
    }
});

test('Hauptablauf auf Englisch', async ({ page }) => {
    test.setTimeout(300_000);
    const errors: string[] = [];
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));

    await page.goto('/register');
    await page.getByLabel('Name').fill('E2E User');
    await page
        .getByLabel('Email address')
        .fill(`en+${Date.now()}@contractlens.test`);
    const password = crypto.randomUUID();
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByLabel('Confirm password').fill(password);
    await page.getByRole('button', { name: 'Create account' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/apis/create');
    await page.getByLabel('Name').fill('Order Service');
    await page.getByRole('button', { name: 'Create', exact: true }).click();

    for (const version of ['v1', 'v2']) {
        await page
            .getByRole('link', { name: 'Upload version' })
            .first()
            .click();
        await page.getByLabel('Label').fill(version);
        await page
            .locator('input[type=file]')
            .setInputFiles(
                `database/seeders/demo/order-service-${version}.yaml`,
            );
        await page.getByRole('button', { name: 'Upload', exact: true }).click();
        await expect(
            page.getByRole('heading', { level: 1, name: 'Order Service' }),
        ).toBeVisible({ timeout: 20_000 });
    }

    await check(page);
    await page.getByRole('link', { name: 'Open comparison' }).first().click();
    // Ohne Consumer blockiert jede brechende Änderung
    await expect(
        page.getByRole('status').filter({ hasText: 'Block' }),
    ).toBeVisible({ timeout: 20_000 });
    await check(page);

    await page.setViewportSize({ width: 375, height: 812 });
    await expectNoHorizontalScroll(page);

    for (const path of [
        '/dashboard',
        '/status',
        '/settings/profile',
        '/settings/tokens',
        '/settings/appearance',
    ]) {
        await page.goto(path);
        await check(page);
        await expectNoHorizontalScroll(page);
    }

    expect(errors).toEqual([]);
});
