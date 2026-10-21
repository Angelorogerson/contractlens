import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

// Reine TS-Logik (E-44); der Alias @ entspricht tsconfig.json ("@/*" → resources/js/*).
export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    test: {
        include: ['resources/js/**/*.test.ts'],
        environment: 'node',
    },
});
