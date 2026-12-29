import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/src/main.tsx'],
            refresh: true,
            detectTls: 'wadih.test',
        }),
        react({
            include: '**/*.{jsx,tsx}',
        }),
        tailwindcss(),
    ],
    server: {
        // Bind IPv4 explicitly: the TLS plugin resolves the host to ::1,
        // but browsers resolve wadih.test to 127.0.0.1 via /etc/hosts.
        host: '0.0.0.0',
        hmr: { host: 'wadih.test' },
    },
    resolve: {
        alias: {
            '@': path.resolve(__dirname, './resources/js/src'),
        },
    },
});