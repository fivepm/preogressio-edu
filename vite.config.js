import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/question-editor.css',
                'resources/js/question-editor.js',
                'resources/css/exam.css',
                'resources/js/exam.js',
                'resources/js/video-upload.js',
                'resources/js/video-player.js',
            ],
            refresh: true,
            fonts: [
                bunny('Poppins', {
                    weights: [700],
                }),
                bunny('Plus Jakarta Sans', {
                    weights: [400, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
