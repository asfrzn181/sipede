<?php
/**
 * Diagnostik sementara. HAPUS file ini setelah selesai pengecekan.
 * Akses: https://domain-anda/cek_server.php?key=sipede2026
 */
if (($_GET['key'] ?? '') !== 'sipede2026') {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/plain; charset=utf-8');

echo "PHP VERSION     : " . PHP_VERSION . PHP_EOL;
echo "PHP VERSION ID  : " . PHP_VERSION_ID . PHP_EOL;
echo "PHP BINARY      : " . (defined('PHP_BINARY') ? PHP_BINARY : '-') . PHP_EOL;
echo "SAPI            : " . PHP_SAPI . PHP_EOL;
echo "SERVER SOFTWARE : " . ($_SERVER['SERVER_SOFTWARE'] ?? '-') . PHP_EOL;
echo "INI FILE        : " . (php_ini_loaded_file() ?: '-') . PHP_EOL;
echo "DOCUMENT ROOT   : " . ($_SERVER['DOCUMENT_ROOT'] ?? '-') . PHP_EOL;
echo "SCRIPT FILENAME : " . ($_SERVER['SCRIPT_FILENAME'] ?? '-') . PHP_EOL;
echo "MINIMAL         : 8.2 (wajib)" . PHP_EOL;
echo str_repeat('-', 60) . PHP_EOL;

$wajib = array('mysqli', 'mbstring', 'openssl', 'curl', 'json', 'xml', 'zip', 'gd', 'fileinfo');
$disarankan = array('intl', 'bcmath', 'opcache');

echo "EKSTENSI WAJIB:" . PHP_EOL;
foreach ($wajib as $ext) {
    printf("  %-12s %s%s", $ext, extension_loaded($ext) ? 'OK' : 'TIDAK ADA', PHP_EOL);
}
echo PHP_EOL . "EKSTENSI DISARANKAN:" . PHP_EOL;
foreach ($disarankan as $ext) {
    printf("  %-12s %s%s", $ext, extension_loaded($ext) ? 'OK' : 'TIDAK ADA', PHP_EOL);
}

echo PHP_EOL . "FUNGSI PHP 8:" . PHP_EOL;
foreach (array('str_contains', 'str_starts_with', 'str_ends_with', 'array_is_list') as $fn) {
    printf("  %-16s %s%s", $fn, function_exists($fn) ? 'OK' : 'TIDAK ADA', PHP_EOL);
}

echo PHP_EOL . "FILE PENTING:" . PHP_EOL;
foreach (array('index.php', '.env', 'vendor/autoload.php', 'application/config/database.php') as $f) {
    printf("  %-32s %s%s", $f, is_file(__DIR__ . '/' . $f) ? 'ADA' : 'TIDAK ADA', PHP_EOL);
}

echo PHP_EOL . "ENV YANG TERBACA APLIKASI:" . PHP_EOL;
$envKeys = array('CI_ENV', 'APP_INDEX_PAGE', 'APP_COOKIE_SECURE', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'ENCRYPTION_KEY', 'MODE_SALDO');
foreach ($envKeys as $k) {
    $srv = isset($_SERVER[$k]) ? (string)$_SERVER[$k] : null;
    $env = getenv($k);
    $mask = function ($v) use ($k) {
        if ($v === null || $v === false || $v === '') {
            return '(kosong)';
        }
        if ($k === 'DB_PASS' || $k === 'ENCRYPTION_KEY') {
            return '*** (' . strlen($v) . ' karakter)';
        }
        return $v;
    };
    printf("  %-18s \$_SERVER=%-34s getenv=%s%s", $k, $mask($srv), $mask($env), PHP_EOL);
}
echo "  putenv tersedia   : " . (function_exists('putenv') ? 'YA' : 'TIDAK') . PHP_EOL;

echo PHP_EOL . "ISI .env (nama variabel saja):" . PHP_EOL;
if (is_file(__DIR__ . '/.env')) {
    $lines = @file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($k) = explode('=', $line, 2);
        echo '  - ' . trim($k) . PHP_EOL;
    }
} else {
    echo "  (file .env tidak ada)" . PHP_EOL;
}

echo PHP_EOL . "HANDLER PHP DI .htaccess:" . PHP_EOL;
$dirs = array(__DIR__, dirname(__DIR__));
foreach ($dirs as $dir) {
    $file = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    echo "  File: {$file} " . (is_file($file) ? '' : '(tidak ada)') . PHP_EOL;
    if (!is_file($file)) {
        continue;
    }
    $lines = @file($file, FILE_IGNORE_NEW_LINES);
    if (!$lines) {
        continue;
    }
    foreach ($lines as $i => $line) {
        if (stripos($line, 'AddHandler') !== false || stripos($line, 'SetHandler') !== false
            || stripos($line, 'php') !== false && stripos($line, 'x-httpd') !== false) {
            printf("    %4d: %s%s", $i + 1, trim($line), PHP_EOL);
        }
    }
}
