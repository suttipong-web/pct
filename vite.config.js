import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/report.css', 'resources/js/report.js', 'resources/css/install.css', 'resources/js/install.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
