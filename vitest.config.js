import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
        coverage: {
            provider: 'v8',
            include: ['resources/js/**/*.js'],
            // Ponto de entrada do Vite: só importa e inicializa módulos.
            exclude: ['resources/js/app.js'],
            thresholds: {
                lines: 90,
                functions: 90,
                branches: 90,
                statements: 90,
            },
        },
    },
});
