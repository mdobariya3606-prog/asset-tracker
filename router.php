<?php

/** Applies the .htaccess rules to PHP's built-in server: php -S localhost:8000 router.php */

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (in_array($path, ['/', '/index.php', '/api.php'], true)) {
    require __DIR__ . ($path === '/api.php' ? '/api.php' : '/index.php');

    return true;
}

if (preg_match('#^/(resources/css|storage/profile_images)/[\w.-]+\.(css|jpe?g|png|webp)$#i', $path)) {
    return false;
}

http_response_code(404);
echo 'Not found';

return true;
