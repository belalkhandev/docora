import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'src/css/app.css',
                'src/app.tsx',
                'src/offline/worker.ts',
            ],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./src', import.meta.url)),
            'next/link': fileURLToPath(new URL('./src/shims/next/link.tsx', import.meta.url)),
            'next/navigation': fileURLToPath(new URL('./src/shims/next/navigation.ts', import.meta.url)),
            'next/image': fileURLToPath(new URL('./src/shims/next/image.tsx', import.meta.url)),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
