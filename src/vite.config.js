import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [laravel({ input: ['resources/css/admin.css', 'resources/css/admin-rtl.css', 'resources/js/admin.js'] })],
});
