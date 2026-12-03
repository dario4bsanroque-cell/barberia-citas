<?php
/*
 * Instalador de Barbería Contrapelo.
 * Crea la base de datos, las tablas y los datos de ejemplo, y genera los hashes de las
 * contraseñas de demo con password_hash(). Si las tablas ya existen, no hace nada.
 *
 * Uso: abrir http://localhost/fabrica-webs/webs/barberia-citas/instalar.php
 *      o desde consola: C:\xampp\php\php.exe instalar.php
 * Después: borra instalar.php.
 */

$archivoConfig = __DIR__ . '/inc/config.php';
require is_file($archivoConfig) ? $archivoConfig : __DIR__ . '/inc/config.example.php';
date_default_timezone_set('Europe/Madrid');

// Contraseña de demo (solo para pruebas en local)
const CLAVE_DEMO = 'demo1234';

$esConsola = PHP_SAPI === 'cli';

/** Muestra el resultado (texto en consola, HTML en navegador) y termina. */
function terminar(string $titulo, array $lineas, int $codigo = 200): void
{
    global $esConsola;
    if ($esConsola) {
        echo $titulo . PHP_EOL . implode(PHP_EOL, $lineas) . PHP_EOL;
        exit($codigo === 200 ? 0 : 1);
    }
    http_response_code($codigo);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>Instalar · Contrapelo</title>'
        . '<link rel="stylesheet" href="assets/css/estilos.css"></head><body>'
        . '<main class="contenedor pila login"><h1 class="titulo-pantalla">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</h1>';
    foreach ($lineas as $l) {
        echo '<p>' . htmlspecialchars($l, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '<p><a class="btn btn--principal" href="index.php">Ir a la web</a></p>'
        . '<p><a class="btn btn--secundario" href="panel/login.php">Ir al panel</a></p></main></body></html>';
    exit;
}

// Solo desde el propio ordenador
if (!$esConsola && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    terminar('Instalador bloqueado', ['El instalador solo funciona desde el propio ordenador.'], 403);
}

if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NOMBRE)) {
    terminar('Nombre de base de datos no válido', ['Revisa DB_NOMBRE en inc/config.php.'], 500);
}

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PUERTO . ';charset=utf8mb4', DB_USUARIO, DB_CLAVE, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    terminar('No hay conexión con MySQL', [
        '¿Está MySQL arrancado en el panel de XAMPP?',
        'Detalle: ' . $ex->getMessage(),
    ], 500);
}

// ¿Ya instalada? Entonces no hacemos nada
$st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
$st->execute([DB_NOMBRE, 'barberos']);
if ((int) $st->fetchColumn() > 0) {
    terminar('La app ya está instalada', ['No se ha cambiado nada.', 'Borra instalar.php.']);
}

/** Ejecuta un archivo .sql sentencia a sentencia (sin las líneas CREATE DATABASE / USE). */
function ejecutar_sql(PDO $pdo, string $archivo): void
{
    $sql = (string) file_get_contents($archivo);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $sentencia) {
        $sentencia = trim($sentencia);
        if ($sentencia === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $sentencia)) {
            continue;
        }
        $pdo->exec($sentencia);
    }
}

try {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NOMBRE . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci');
    $pdo->exec('USE `' . DB_NOMBRE . '`');
    ejecutar_sql($pdo, __DIR__ . '/sql/esquema.sql');
    ejecutar_sql($pdo, __DIR__ . '/sql/datos-ejemplo.sql');

    $hash = $pdo->prepare('UPDATE barberos SET password_hash = ? WHERE usuario = ?');
    $hash->execute([password_hash(CLAVE_DEMO, PASSWORD_DEFAULT), 'admin']);
    $hash->execute([password_hash(CLAVE_DEMO, PASSWORD_DEFAULT), 'marina']);
} catch (PDOException $ex) {
    terminar('No se ha podido instalar', ['Detalle: ' . $ex->getMessage()], 500);
}

terminar('Instalación terminada', [
    'Base de datos «' . DB_NOMBRE . '» creada con datos de ejemplo ficticios.',
    'Credenciales de demo (solo en local): admin / ' . CLAVE_DEMO . ' (admin) y marina / ' . CLAVE_DEMO . ' (barbero).',
    'Cambia estas contraseñas en Ajustes si la app sale de tu ordenador.',
    'Borra instalar.php.',
]);
