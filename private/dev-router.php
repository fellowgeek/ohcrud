<?php
// Serve a local checkout with php -S 127.0.0.1:8000 -t public private/dev-router.php.
if (PHP_SAPI !== 'cli-server' || $_SERVER['REMOTE_ADDR'] !== '127.0.0.1' ||
    $_SERVER['HTTP_HOST'] !== '127.0.0.1:' . $_SERVER['SERVER_PORT']) {
    http_response_code(403);
    exit();
}

// Let PHP serve only known static assets from their canonical paths.
$root = dirname(__DIR__) . '/public';
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
$asset = '~^/(?:themes/[\w-]+/assets|global/(?:css|js|images|minified)|app/components)/[\w./-]+\.(?:css|js|jpg|jpeg|png|gif|webp|ico|svg|woff2?|ttf)$~iD';
$upload = '~^/global/files/[\w.-]+\.(?:jpg|jpeg|png|gif|webp)$~iD';
if (preg_match($asset, $path) === 1 || preg_match($upload, $path) === 1) {
    if (realpath($root . $path) === $root . $path && is_file($root . $path) == true) {
        return false;
    }
    http_response_code(404);
    exit();
}

// Keep application requests on the regular bootstrap, including same-origin checks.
$_SERVER['REQUEST_SCHEME'] = 'http';
chdir($root);
require $root . '/index.php';
