<?php
/*
 * Conexión PDO única. Siempre consultas preparadas.
 * No se cambia la zona horaria de MySQL: las fechas se calculan en PHP (hora local).
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PUERTO . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USUARIO, DB_CLAVE, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            error_log('Contrapelo, conexión: ' . $ex->getMessage());
            error_db(MODO_DEBUG ? $ex->getMessage() : null);
        }
    }
    return $pdo;
}

/** Página mínima cuando no hay base de datos. */
function error_db(?string $detalle = null): void
{
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Sin conexión · ' . e(NOMBRE_NEGOCIO) . '</title></head><body>'
        . '<h1>Ahora mismo no podemos abrir la agenda</h1>'
        . '<p>No hay conexión con la base de datos. Si eres de la barbería: comprueba que MySQL está arrancado en XAMPP y que has ejecutado <code>instalar.php</code>.</p>';
    if ($detalle !== null) {
        echo '<pre>' . e($detalle) . '</pre>';
    }
    echo '</body></html>';
    exit;
}
