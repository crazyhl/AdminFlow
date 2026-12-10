import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'packages/cms/resources/css/frontend.css',
                'packages/cms/resources/css/theme-profile.css',
                'packages/cms/resources/css/theme-reading.css',
                'packages/cms/resources/js/frontend.js',
                'packages/cms/resources/js/post-cover.js',
                'packages/cms/resources/css/cms.css',
                'packages/cms/resources/js/cms-editor.js',
                'packages/cms/resources/js/cms-preview.js',
                'packages/cms/resources/js/media.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        hmr: {
            host: 'localhost',
        },
    },
});
