import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    build: {
        rolldownOptions: {
            output: {
                codeSplitting: {
                    groups: [
                        {
                            name: 'vendor-react',
                            test: /node_modules[/\\](?:react|react-dom|scheduler)[/\\]/,
                            priority: 30,
                        },
                        {
                            name: 'vendor-inertia',
                            test: /node_modules[/\\](?:@inertiajs|axios|es-toolkit)[/\\]/,
                            priority: 25,
                        },
                        {
                            name: 'vendor-charts',
                            test: /node_modules[/\\](?:chart\.js|@kurkle)[/\\]/,
                            priority: 20,
                        },
                    ],
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
