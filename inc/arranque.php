<?php
/*
 * Arranque común: configuración, librerías, rutas, cabeceras de seguridad y sesión.
 * Todas las páginas empiezan con: require __DIR__ . '/inc/arranque.php';
 */

// 1. Configuración (si no hay config.php local, se usa la de ejemplo)
$archivoConfig = __DIR__ . '/config.php';
require is_file($archivoConfig) ? $archivoConfig : __DIR__ . '/config.example.php';
date_default_timezone_set('Europe/Madrid');

// 2. Librerías
require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/flash.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/huecos.php';
require __DIR__ . '/citas.php';
require __DIR__ . '/panel.php';

// 3. Rutas: RAIZ es el prefijo relativo hasta la raíz de la app ('' o '../')
//    y RUTA_BASE la ruta web de la app (por ejemplo /fabrica-webs/webs/barberia-citas).
$raizApp   = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$scriptFis = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
if ($raizApp !== '' && stripos($scriptFis, $raizApp . '/') === 0) {
    $relativo = substr($scriptFis, strlen($raizApp)); // p. ej. /panel/agenda.php
} else {
    $relativo = '/' . basename($scriptFis);
}
define('RAIZ', str_repeat('../', max(0, substr_count($relativo, '/') - 1)));

$nombreScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if ($relativo !== '' && strtolower(substr($nombreScript, -strlen($relativo))) === strtolower($relativo)) {
    define('RUTA_BASE', substr($nombreScript, 0, -strlen($relativo)));
} else {
    define('RUTA_BASE', rtrim(dirname($nombreScript), '/'));
}
unset($raizApp, $scriptFis, $relativo, $nombreScript, $archivoConfig);

// 4. Cabeceras de seguridad (sin CDNs: todo sale de nuestro dominio)
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin'); // los enlaces con token no se filtran a otras webs

// 5. Sesión segura
$esHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('contrapelo_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => RUTA_BASE === '' ? '/' : RUTA_BASE . '/',
    'secure'   => $esHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
unset($esHttps);
