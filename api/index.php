<?php

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$tmpDirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

$envOverrides = [
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/cache/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
    'LOG_CHANNEL' => 'stderr',
];

foreach ($envOverrides as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

// Perbaiki REQUEST_URI jika terisi /api/index.php oleh bridge vercel-php
if (isset($_SERVER['REQUEST_URI']) && str_starts_with($_SERVER['REQUEST_URI'], '/api/index.php')) {
    $cleanUri = substr($_SERVER['REQUEST_URI'], strlen('/api/index.php'));
    $_SERVER['REQUEST_URI'] = $cleanUri === '' ? '/' : $cleanUri;
}

$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Tes diagnostik sementara: buka URL/?check=1 untuk melihat isi response Laravel sebelum dikirim
if (isset($_GET['check'])) {
    require __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $request = Illuminate\Http\Request::capture();
    $response = $kernel->handle($request);

    header('Content-Type: text/plain; charset=utf-8');
    echo "URI diterima Laravel: " . $request->getRequestUri() . "\n";
    echo "HTTP Status dari Laravel: " . $response->getStatusCode() . "\n";
    echo "Panjang Konten HTML: " . strlen($response->getContent()) . " bytes\n";
    echo "Lokasi Redirect (jika ada): " . ($response->headers->get('Location') ?? 'Tidak ada') . "\n\n";
    echo "--- 500 KARAKTER PERTAMA OUTPUT ---\n";
    echo substr($response->getContent(), 0, 500);
    exit;
}

require __DIR__ . '/../public/index.php';