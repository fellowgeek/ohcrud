<?php
// Prepare a new SQLite checkout for the loopback development server.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$root = dirname(__DIR__);
$settings = $root . '/public/settings.php';
if (file_exists($settings) == true || is_link($settings) == true || file_exists($root . '/var/data.db') == true) {
    fwrite(STDERR, "Local settings or database already exist. Keep your existing secret and run private/migrate.php to upgrade.\n");
    exit(1);
}
if (extension_loaded('pdo_sqlite') == false) {
    fwrite(STDERR, "Enable pdo_sqlite for local development.\n");
    exit(1);
}

// Keep private state outside the document root. Only the current user needs access.
umask(0077);
foreach (['var/logs', 'var/cache', 'public/global/files', 'public/global/minified'] as $directory) {
    $path = $root . '/' . $directory;
    if (is_dir($path) == false && mkdir($path, 0700, true) == false) {
        fwrite(STDERR, "Unable to prepare the local runtime directories.\n");
        exit(1);
    }
}

// Derive local settings from the distributed template and refuse unexpected template changes.
$source = file_get_contents($root . '/public/settings.sample.php');
$replacements = [
    'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX' => bin2hex(random_bytes(32)),
    "'DRIVER' => 'MYSQL'" => "'DRIVER' => 'SQLITE'",
    "'/data/data.db'" => "dirname(__DIR__) . '/var/data.db'",
    "'/logs/'" => "dirname(__DIR__) . '/var/logs/'",
    "'/ramdisk/'" => "dirname(__DIR__) . '/var/cache/'",
    "define('__OHCRUD_SESSION_SECURE_COOKIE__', true)" => "define('__OHCRUD_SESSION_SECURE_COOKIE__', false)",
];
foreach ($replacements as $original => $replacement) {
    if (substr_count($source, $original) !== 1) {
        fwrite(STDERR, "Unexpected settings template. Configure public/settings.php manually.\n");
        exit(1);
    }
    $source = str_replace($original, $replacement, $source);
}

// Exclusive creation prevents a concurrent setup from overwriting the secret.
$handle = fopen($settings, 'x');
if ($handle === false || fwrite($handle, $source) !== strlen($source)) {
    fwrite(STDERR, "Unable to write local settings.\n");
    exit(1);
}
fclose($handle);
echo "Local SQLite configuration ready. Run ./private/create-admin.sh admin admin@example.com to initialize the database and create your first account.\n";
