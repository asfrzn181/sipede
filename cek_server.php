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

echo "PHP VERSION : " . PHP_VERSION . PHP_EOL;
echo "PHP BINARY  : " . (defined('PHP_BINARY') ? PHP_BINARY : '-') . PHP_EOL;
echo "SAPI        : " . PHP_SAPI . PHP_EOL;
echo "MINIMAL     : 8.2 (wajib)" . PHP_EOL;
echo str_repeat('-', 50) . PHP_EOL;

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
