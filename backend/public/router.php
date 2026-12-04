<?php

/**
 * Router para el servidor PHP integrado (php -S) en Railway y desarrollo local.
 * Sirve archivos estáticos reales (assets de Vue en /app/, uploads, favicon) directamente
 * y delega las rutas de la API (/api/*) y el fallback SPA al front-controller de CodeIgniter 4.
 */

$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = __DIR__ . $uri;

if ($uri !== '/' && is_file($path)) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
