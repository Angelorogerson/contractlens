import AxeBuilder from '@axe-core/playwright';
import { expect } from '@playwright/test';
import type { Page } from '@playwright/test';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

/** axe-Verstöße mit impact serious oder critical. */
export async function seriousViolations(page: Page) {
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

/** Die Seite darf bei keiner Breite waagerecht scrollen. */
export async function expectNoHorizontalScroll(page: Page) {
    expect(
        await page.evaluate(
            () =>
                document.documentElement.scrollWidth -
                document.documentElement.clientWidth,
        ),
        `waagerechtes Scrollen auf ${page.url()}`,
    ).toBeLessThanOrEqual(0);
}
