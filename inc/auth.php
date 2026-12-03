<?php
/*
 * Autenticación del panel y límite de intentos por IP.
 * Los permisos se comprueban SIEMPRE en el servidor, en cada petición.
 */

/** Barbero con sesión iniciada (leído de la base de datos en cada petición) o null. */
function usuario_actual(): ?array
{
    static $usuario = false;
    if ($usuario !== false) {
        return $usuario;
    }
    $usuario = null;
    if (!empty($_SESSION['usuario_id'])) {
        $st = db()->prepare('SELECT id, nombre, usuario, rol FROM barberos
                             WHERE id = ? AND activo = 1 AND usuario IS NOT NULL AND password_hash IS NOT NULL');
        $st->execute([(int) $_SESSION['usuario_id']]);
        $fila = $st->fetch();
        $usuario = $fila ?: null;
    }
    return $usuario;
}

function es_admin(): bool
{
    $u = usuario_actual();
    return $u !== null && $u['rol'] === 'admin';
}

/** ¿La petición pide solo un fragmento (hoja inferior / buscador con JS)? */
function es_parcial(): bool
{
    return ($_GET['parcial'] ?? '') === '1';
}

/** Exige sesión. Si caducó por inactividad, avisa y manda al login. */
function requiere_login(): array
{
    $caducada = !empty($_SESSION['usuario_id']) && isset($_SESSION['ultimo'])
        && time() - (int) $_SESSION['ultimo'] > SESION_INACTIVA_MIN * 60;
    if ($caducada) {
        cerrar_sesion();
        session_start();
        flash('error', 'Tu sesión ha caducado. Vuelve a entrar.');
    }
    $usuario = usuario_actual();
    if ($usuario === null || $caducada) {
        if (es_parcial()) {
            http_response_code(401);
            exit;
        }
        redirigir('login.php');
    }
    $_SESSION['ultimo'] = time();
    sin_cache();
    return $usuario;
}

/** Exige rol admin. Si no lo es: 403 y le lleva a la Agenda. */
function requiere_admin(): array
{
    $usuario = requiere_login();
    if ($usuario['rol'] !== 'admin') {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<link rel="stylesheet" href="' . e(RAIZ) . 'assets/css/estilos.css">'
            . '<title>Solo para admin · ' . e(NOMBRE_CORTO) . '</title></head>'
            . '<body><main class="contenedor pila login"><h1 class="titulo-pantalla">Esta parte es solo para admin</h1>'
            . '<p>Los servicios y el horario los cambia quien administra la barbería.</p><a class="btn btn--principal" href="agenda.php">Ir a la agenda</a></main></body></html>';
        exit;
    }
    return $usuario;
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

// ---------------------------------------------------------------- Límite de intentos

/** ¿Esta IP ha fallado ya INTENTOS_MAX veces en la ventana? tipo: 'login' o 'cancelar' */
function intentos_superados(string $tipo): bool
{
    $desde = date('Y-m-d H:i:s', time() - INTENTOS_VENTANA_MIN * 60);
    $st = db()->prepare('SELECT COUNT(*) FROM intentos WHERE tipo = ? AND ip = ? AND creado_en >= ?');
    $st->execute([$tipo, ip_cliente(), $desde]);
    return (int) $st->fetchColumn() >= INTENTOS_MAX;
}

function registrar_intento(string $tipo): void
{
    $pdo = db();
    $pdo->prepare('INSERT INTO intentos (tipo, ip, creado_en) VALUES (?, ?, ?)')
        ->execute([$tipo, ip_cliente(), ahora_sql()]);
    // Limpieza de intentos viejos (más de un día)
    $pdo->prepare('DELETE FROM intentos WHERE creado_en < ?')
        ->execute([date('Y-m-d H:i:s', time() - 86400)]);
}

function limpiar_intentos(string $tipo): void
{
    db()->prepare('DELETE FROM intentos WHERE tipo = ? AND ip = ?')->execute([$tipo, ip_cliente()]);
}
