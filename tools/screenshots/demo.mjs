import { spawn, spawnSync } from 'node:child_process';
import { existsSync, readFileSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const bundleDir = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const demoDir = join(tmpdir(), 'easyadmin-docs-screenshots', 'demo');
const demoRepository = 'https://github.com/EasyCorp/easyadmin-demo.git';

const env = {
    ...process.env,
    APP_ENV: 'dev',
    APP_DEBUG: '1',
    PHP_CLI_SERVER_WORKERS: '4',
};

function run(command, ...args) {
    const { error, status, stdout, stderr } = spawnSync(command, args, { cwd: demoDir, env, encoding: 'utf8' });
    if (error || 0 !== status) {
        throw new Error(`"${command} ${args.join(' ')}" failed.\n${error ?? stdout + stderr}`);
    }
}

export function setUpDemo(patches) {
    if (!existsSync(demoDir)) {
        const { status } = spawnSync('git', ['clone', '--quiet', '--depth=1', demoRepository, demoDir], {
            stdio: 'inherit',
        });
        if (0 !== status) {
            throw new Error(`The demo could not be downloaded from ${demoRepository}.`);
        }
    }
    run('git', 'fetch', '--quiet', '--depth=1', 'origin', 'HEAD');
    // this also restores the database of the demo, so the images always show the same data
    run('git', 'reset', '--quiet', '--hard', 'FETCH_HEAD');

    for (const { file, search, replace } of patches) {
        const path = join(demoDir, file);
        const contents = readFileSync(path, 'utf8');
        const patchedContents = contents.replace(search, () => replace);
        if (patchedContents === contents) {
            throw new Error(
                `The demo has changed: "${search}" was not found in "${file}". Update the patches in shots.mjs.`
            );
        }
        writeFileSync(path, patchedContents);
    }

    // the demo must use the code of this checkout instead of the released version of the bundle;
    // the link is removed before running Composer, so it can never change the files of the checkout
    const installedBundleDir = join(demoDir, 'vendor/easycorp/easyadmin-bundle');
    rmSync(installedBundleDir, { recursive: true, force: true });
    run('composer', 'install', '--quiet', '--no-interaction', '--no-scripts');
    rmSync(installedBundleDir, { recursive: true, force: true });
    symlinkSync(bundleDir, installedBundleDir);

    run('php', 'bin/console', 'cache:clear');
    run('php', 'bin/console', 'assets:install', '--symlink', 'public');
    run('php', 'bin/console', 'importmap:install');
}

export async function serveDemo() {
    const port = await findFreePort();
    // the PHP server starts several workers, which only stop when the whole process group is killed
    const server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', 'public'], {
        cwd: demoDir,
        env,
        stdio: 'ignore',
        detached: true,
    });
    const stop = () => {
        try {
            process.kill(-server.pid);
        } catch (error) {
            if ('ESRCH' !== error.code) {
                throw error;
            }
        }
    };
    const url = `http://127.0.0.1:${port}`;

    for (let attempt = 0; attempt < 50; attempt++) {
        try {
            await fetch(`${url}/favicon.png`);

            return { url, stop };
        } catch {
            await new Promise((resolve) => setTimeout(resolve, 100));
        }
    }

    stop();
    throw new Error('The PHP web server of the demo did not start.');
}

function findFreePort() {
    return new Promise((resolve, reject) => {
        const probe = createServer();
        probe.on('error', reject);
        probe.listen(0, '127.0.0.1', () => {
            const { port } = probe.address();
            probe.close(() => resolve(port));
        });
    });
}
