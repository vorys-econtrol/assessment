import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';
import { resolve } from 'path';

const plugins = [
    laravel({
        input: ['resources/js/app.ts'],
        ssr: 'resources/js/ssr.ts',
        refresh: true,
    }),
    tailwindcss(),
    vue({
        template: {
            transformAssetUrls: {
                base: null,
                includeAbsolute: false,
            },
        },
    }),
];

// Only add wayfinder if not in Node Docker container (where PHP isn't available)
// Skip wayfinder in Docker dev environment to avoid PHP dependency in Node container
if (!process.env.DOCKER_NODE_CONTAINER) {
    // Only enable wayfinder if we're likely in a local dev environment with PHP
    // In Docker, wayfinder generation should be handled separately or during build
    plugins.splice(2, 0, wayfinder({
        formVariants: true,
    }));
}

export default defineConfig({
    plugins,
    resolve: {
        alias: {
            '@': resolve(__dirname, './resources/js'),
        },
    },
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        hmr: {
            host: 'localhost',
        },
    },
});
