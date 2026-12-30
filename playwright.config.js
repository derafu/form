import {defineConfig} from '@playwright/test';

export default defineConfig({
    testDir: 'tests/browser',
    use: {baseURL: 'http://127.0.0.1:8775'},
    projects: [{name: 'chromium', use: {browserName: 'chromium'}}],
    // The server of the examples, with the libraries of the CDN.
    webServer: {
        command: 'php -S 127.0.0.1:8775 tests/examples/server.php',
        url: 'http://127.0.0.1:8775/',
        reuseExistingServer: false,
        timeout: 30000,
    },
});
