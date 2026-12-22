import { createHash } from 'node:crypto';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { defineConfig } from '@playwright/test';

const port = Number(process.env.BROWSER_TESTS_PORT ?? 8899);
const baseURL = `http://127.0.0.1:${port}`;

// a debugger that starts with every request (e.g. the one of an IDE) would stop the scripts
const php = 'php -d xdebug.start_with_request=no';

// the test app stores its cache and databases in the temporary directory of PHP; this one isn't shared
// with PHPUnit (which deletes that cache) nor with other checkouts of the repository
const checkoutId = createHash('md5')
    .update(import.meta.dirname)
    .digest('hex')
    .slice(0, 8);
const phpTemporaryDir = join(tmpdir(), `easyadmin-browser-tests-${checkoutId}`);

export default defineConfig({
    testDir: './tests',
    outputDir: './var/results',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    workers: 4,
    reporter: [['list'], ['html', { open: 'never', outputFolder: './var/report' }]],
    expect: { timeout: 10_000 },
    use: {
        baseURL,
        viewport: { width: 1280, height: 900 },
        locale: 'en-US',
        timezoneId: 'UTC',
        contextOptions: { reducedMotion: 'reduce' },
        trace: 'retain-on-failure',
    },
    projects: [
        { name: 'chromium', use: { browserName: 'chromium' } },
        { name: 'webkit', use: { browserName: 'webkit' } },
    ],
    webServer: {
        command: `${php} setup.php && ${php} -S 127.0.0.1:${port} router.php`,
        env: { TMPDIR: phpTemporaryDir, PHP_CLI_SERVER_WORKERS: '6' },
        url: `${baseURL}/admin/category`,
        reuseExistingServer: false,
        timeout: 60_000,
        // the default SIGKILL would leave the workers of the PHP server running
        gracefulShutdown: { signal: 'SIGTERM', timeout: 2000 },
        // PHP displays the errors of setup.php in stdout and the access log of the server in stderr
        stdout: 'pipe',
        stderr: 'ignore',
    },
});
