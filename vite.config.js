import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ command }) => {
    const appOrigin = process.env.SOMTAM_DEV_ORIGIN;
    const viteOrigin = process.env.SOMTAM_DEV_VITE_ORIGIN;
    const lan = command === 'serve' && appOrigin && viteOrigin ? new URL(viteOrigin) : null;
    const appPort = lan ? new URL(appOrigin).port : null;

    return {
        cacheDir: lan ? process.env.SOMTAM_DEV_VITE_CACHE : undefined,
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
                hotFile: lan ? process.env.SOMTAM_DEV_HOT_FILE : undefined,
            }),
            tailwindcss(),
        ],
        server: {
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
            ...(lan && {
                host: lan.hostname,
                port: Number(lan.port),
                origin: lan.origin,
                strictPort: true,
                cors: {
                    origin: [
                        appOrigin,
                        'http://127.0.0.1:' + appPort,
                        'http://localhost:' + appPort,
                    ],
                },
                hmr: {
                    host: lan.hostname,
                    clientPort: Number(lan.port),
                },
            }),
        },
    };
});
