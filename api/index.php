<?php

// Tangkap Fatal Error sebelum script mati tanpa output
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
        }
        echo "FATAL ERROR:\n{$error['message']}\nFile: {$error['file']}:{$error['line']}";
    }
});

if (isset($_GET['envcheck'])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "PHP: " . PHP_VERSION . "\n";
    echo "pdo_pgsql: " . (extension_loaded('pdo_pgsql') ? 'ADA' : 'TIDAK ADA') . "\n";
    echo "pgsql: " . (extension_loaded('pgsql') ? 'ADA' : 'TIDAK ADA') . "\n";
    echo "mbstring: " . (extension_loaded('mbstring') ? 'ADA' : 'TIDAK ADA') . "\n";
    echo "openssl: " . (extension_loaded('openssl') ? 'ADA' : 'TIDAK ADA') . "\n";
    echo "vendor/autoload: " . (file_exists(__DIR__ . '/../vendor/autoload.php') ? 'ADA' : 'TIDAK ADA') . "\n";
    echo "DB_HOST: " . (getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'KOSONG')) . "\n";
    echo "APP_KEY: " . (getenv('APP_KEY') ? 'TERISI' : 'KOSONG') . "\n";
    exit;
}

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

if (isset($_GET['path'])) {
    $path = '/' . ltrim($_GET['path'], '/');
    $queryParams = $_GET;
    unset($queryParams['path']);
    $qs = http_build_query($queryParams);
    $_SERVER['REQUEST_URI'] = $qs !== '' ? "{$path}?{$qs}" : $path;
} elseif (isset($_SERVER['REQUEST_URI']) && str_starts_with($_SERVER['REQUEST_URI'], '/api/index.php')) {
    $cleanUri = substr($_SERVER['REQUEST_URI'], strlen('/api/index.php'));
    $_SERVER['REQUEST_URI'] = $cleanUri === '' ? '/' : $cleanUri;
}

$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../public/index.php';