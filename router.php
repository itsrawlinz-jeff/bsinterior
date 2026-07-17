<?php
/**
 * PHP built-in server router for CodeIgniter:
 * - serve existing files directly
 * - route everything else through index.php with CI-compatible server vars
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

// Emulate Apache rewrite vars so CodeIgniter can parse pretty URLs.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['PATH_INFO'] = $uri;

require_once __DIR__ . '/index.php';
