<?php
// Before PHP 8.4, the built-in server does not run auto_prepend_file for a router script.
if (ini_get('auto_prepend_file')) {
    require_once ini_get('auto_prepend_file');
}
$routes = [
    '/contradictory-item' => 'contradictory-item.php',
    '/pending-uploads' => 'pending-uploads.php',
    '/site-assignment' => 'site-assignment.php',
    '/site-resources' => 'site-resources.php',
    '/url-ingestion' => 'url-ingestion.php',
];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!isset($routes[$path])) {
    http_response_code(404);
    exit;
}
require __DIR__ . '/' . $routes[$path];
