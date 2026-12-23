<?php

// Router for "php -S" that serves DefaultApp and its assets. Each Playwright worker uses its own
// SQLite database, selected with the X-Test-Token header; "POST /_reset" restores its initial data.

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Kernel;
use Symfony\Component\HttpFoundation\Request;
use Twig\TwigFunction;

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], \PHP_URL_PATH));

if (str_starts_with($path, '/bundles/easyadmin/')) {
    $publicDir = realpath(__DIR__.'/../../public');
    $file = realpath($publicDir.substr($path, \strlen('/bundles/easyadmin')));
    if (false === $file || !str_starts_with($file, $publicDir.\DIRECTORY_SEPARATOR) || !is_file($file)) {
        http_response_code(404);

        return true;
    }

    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2', 'png' => 'image/png'];
    header('Content-Type: '.($types[pathinfo($file, \PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('Cache-Control: max-age=3600');
    readfile($file);

    return true;
}

require __DIR__.'/../../vendor/autoload.php';
date_default_timezone_set('UTC');

$token = '_'.(int) ($_SERVER['HTTP_X_TEST_TOKEN'] ?? 0);
$_SERVER['TEST_TOKEN'] = $_ENV['TEST_TOKEN'] = $token;

$kernel = new Kernel();
$database = $kernel->getCacheDir().'/test_database%s.sqlite';
if ('/_reset' === $path || !is_file(sprintf($database, $token))) {
    copy(sprintf($database, '_seed'), sprintf($database, $token));
    if ('/_reset' === $path) {
        return true;
    }
}

$kernel->boot();

// NelmioSecurityBundle provides this function in real applications. It's added here instead of in
// DefaultApp because the templates render a different HTML when it exists
$nonce = base64_encode(random_bytes(16));
$kernel->getContainer()->get('test.service_container')->get('twig')
    ->addFunction(new TwigFunction('csp_nonce', static fn (string $usage): string => $nonce));

// inline styles that a strict policy blocks: the ones of the Flag component (its docs mention it) and
// the sample of ColorField (with the default color of the browsers). Any other inline style is an error
$knownInlineStyles = [
    'border-radius: var(--flag-radius, 2px); outline: 1px solid var(--flag-outline-color, color-mix(in srgb, currentColor 20%, transparent)); outline-offset: var(--flag-outline-offset, -1px)',
    'margin-inline-start: var(--flag-name-gap, 0.375em)',
    'background: #000000; ',
];
$knownInlineStyleHashes = array_map(static fn (string $style): string => sprintf("'sha256-%s'", base64_encode(hash('sha256', $style, true))), $knownInlineStyles);

$request = Request::createFromGlobals();
$response = $kernel->handle($request);
// a nonce instead of 'self' also detects the <script> and <link> tags that don't print it
$response->headers->set('Content-Security-Policy', implode('; ', [
    "default-src 'none'",
    "script-src 'nonce-$nonce'",
    "style-src 'nonce-$nonce'",
    "style-src-attr 'unsafe-hashes' ".implode(' ', $knownInlineStyleHashes),
    "img-src 'self' data: blob:",
    "font-src 'self'",
    "connect-src 'self'",
    "form-action 'self'",
    "base-uri 'none'",
]));
$response->send();
$kernel->terminate($request, $response);
