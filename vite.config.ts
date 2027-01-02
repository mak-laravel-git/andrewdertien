import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    resolve: {
        dedupe: ['react', 'react-dom'],
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            // Every font still loads when a page uses it. Only the two that most first
            // screens show are fetched early: preloading all of them cost about 800 KB.
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                    preload: false,
                }),
                bunny('Manrope', {
                    weights: [700, 800],
                    preload: false,
                }),
                bunny('DM Sans', {
                    weights: [400, 500, 600, 700],
                    preload: [{ weight: 400 }],
                }),
                bunny('Fraunces', {
                    weights: [600, 700],
                    styles: ['normal', 'italic'],
                    preload: false,
                }),
                bunny('Caveat', {
                    weights: [600, 700],
                    preload: false,
                }),
                bunny('Press Start 2P', {
                    weights: [400],
                    preload: true,
                }),
                bunny('VT323', {
                    weights: [400],
                    preload: false,
                }),
            ],
        }),
        inertia(),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ],
});
