<?php
/**
 * router.php — dev-server router for `php -S`
 * Serves real files (CSS/JS/images/fonts) as-is; everything else goes to PHP.
 * Not needed on Apache/XAMPP (use the .htaccess there instead).
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;   // let PHP's built-in server serve it with the right MIME type
}
require __DIR__ . '/index.php';
