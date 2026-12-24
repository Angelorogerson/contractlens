import { defineConfig, devices } from '@playwright/test';

// 12.6: Standard-Port 8001; lokal per E2E_PORT überschreibbar, falls 8001 belegt ist (AB-13)
const port = process.env.E2E_PORT ?? '8001';

export default defineConfig({
    testDir: './e2e',
    globalSetup: './e2e/global-setup.ts',
    retries: process.env.CI ? 1 : 0,
    // php artisan serve bedient Anfragen nacheinander; parallele Browser blockieren sich gegenseitig
    workers: 1,
    // php artisan serve ist einprozessig und E2E nutzt die sync-Queue; auf ausgelasteten Maschinen reichen 5 s nicht
    expect: { timeout: Number(process.env.E2E_EXPECT_TIMEOUT ?? 10_000) },
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        trace: 'retain-on-failure',
        // Die App folgt der Browsersprache; e2e/english.spec.ts stellt auf Englisch um
        locale: 'de-DE',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${port}`,
        url: `http://127.0.0.1:${port}/up`,
        reuseExistingServer: !process.env.CI,
        timeout: 60_000,
        env: { APP_ENV: 'e2e' },
    },
});
