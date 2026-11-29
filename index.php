<?php

// SIPEDE membutuhkan PHP >= 8.2 (lihat composer.json).
if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('SIPEDE membutuhkan PHP 8.2 atau lebih baru. Versi PHP yang aktif saat ini: ' . PHP_VERSION
        . '. Ubah versi PHP subdomain ini di cPanel (MultiPHP Manager / Select PHP Version) menjadi PHP 8.2 atau 8.3.');
}

// Otomatis memuat konfigurasi dari file .env jika tersedia (untuk kemudahan setup di cPanel)
if (is_file(__DIR__ . '/.env')) {
    $envLines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val, " \t\n\r\0\x0B\"'");
            // Nilai dari .env mengisi variabel yang belum ada ATAU masih kosong.
            if (!isset($_SERVER[$key]) || $_SERVER[$key] === '') {
                $_SERVER[$key] = $val;
            }
            if (!isset($_ENV[$key]) || $_ENV[$key] === '') {
                $_ENV[$key] = $val;
            }
            if (function_exists('putenv')) {
                putenv("{$key}={$val}");
            }
        }
    }
}

define('ENVIRONMENT', $_SERVER['CI_ENV'] ?? getenv('CI_ENV') ?: 'development');
if (ENVIRONMENT === 'development') {
    error_reporting(-1);
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
}

$path = __DIR__ . '/vendor/autoload.php';
if (is_file($path)) {
    require_once $path;
}
$system_path = is_dir(__DIR__ . '/vendor/pocketarc/codeigniter/system')
    ? realpath(__DIR__ . '/vendor/pocketarc/codeigniter/system') : realpath(__DIR__ . '/system');
if (!$system_path) {
    http_response_code(503);
    exit('CodeIgniter system directory ontbreekt. Voer composer install uit.');
}
define('SELF', basename(__FILE__));
define('BASEPATH', rtrim($system_path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('SYSDIR', basename(BASEPATH));
define('APPPATH', realpath(__DIR__ . '/application') . DIRECTORY_SEPARATOR);
define('VIEWPATH', APPPATH . 'views' . DIRECTORY_SEPARATOR);
$assign_to_config['composer_autoload'] = is_file($path) ? $path : FALSE;
require_once BASEPATH . 'core/CodeIgniter.php';
