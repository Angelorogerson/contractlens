import { execSync } from 'node:child_process';

/** Frische E2E-Datenbank vor jedem Lauf (12.6). */
export default function globalSetup(): void {
    execSync('php artisan migrate:fresh --env=e2e --force', {
        stdio: 'inherit',
    });
}
