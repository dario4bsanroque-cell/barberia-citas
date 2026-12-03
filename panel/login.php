<?php
/*
 * Login del panel: password_verify, regeneración de sesión y 5 intentos por IP cada 15 min.
 */
require __DIR__ . '/../inc/arranque.php';
sin_cache();

if (usuario_actual() !== null) {
    redirigir('agenda.php');
}

$error = null;
$usuarioEscrito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_o_volver('login.php');
    $usuarioEscrito = mb_strtolower_seguro(param_texto($_POST, 'usuario'));
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';

    if (intentos_superados('login')) {
        $error = 'Demasiados intentos. Espera 15 minutos.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM barberos
                             WHERE usuario = ? AND activo = 1 AND password_hash IS NOT NULL');
        $st->execute([$usuarioEscrito]);
        $fila = $st->fetch();

        // Si el usuario no existe, verificamos igualmente contra un hash falso (mismo tiempo de respuesta)
        $hash = $fila ? $fila['password_hash'] : password_hash('no-existe-' . random_int(0, 999999), PASSWORD_DEFAULT);
        $valida = password_verify($clave, $hash) && $fila;

        if ($valida) {
            if (password_needs_rehash($fila['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE barberos SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($clave, PASSWORD_DEFAULT), $fila['id']]);
            }
            limpiar_intentos('login');
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $fila['id'];
            $_SESSION['ultimo'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32)); // token nuevo tras entrar
            redirigir('agenda.php');
        }
        registrar_intento('login');
        $error = 'Usuario o contraseña incorrectos.';
    }
    http_response_code(422);
}

/** Minúsculas sin depender de mbstring. */
function mb_strtolower_seguro(string $texto): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
}
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#16233A">
  <title>Entrar · Panel <?= e(NOMBRE_CORTO) ?></title>
  <link rel="stylesheet" href="../assets/css/estilos.css">
  <link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
  <script src="../assets/js/app.js" defer></script>
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<main id="contenido" class="contenedor login pila" tabindex="-1">
  <h1 class="titulo-pantalla"><span class="marca marca--grande"><?= e(NOMBRE_CORTO) ?></span><span class="sr"> · </span><span class="login__sub">Panel de la barbería</span></h1>

  <?php if ($error !== null): ?>
    <p class="aviso aviso--error" role="alert" id="error-login"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post" action="login.php" class="formulario pila" novalidate>
    <?= csrf_campo() ?>
    <div class="campo<?= $error !== null ? ' campo--error' : '' ?>">
      <label for="usuario">Usuario</label>
      <input id="usuario" name="usuario" type="text" autocomplete="username" autocapitalize="none" spellcheck="false"
             maxlength="40" required value="<?= e($usuarioEscrito) ?>"
             <?= $error !== null ? 'aria-invalid="true" aria-describedby="error-login" autofocus' : '' ?>>
    </div>
    <div class="campo">
      <label for="clave">Contraseña</label>
      <div class="campo__con-boton">
        <input id="clave" name="clave" type="password" autocomplete="current-password" maxlength="200" required>
        <button type="button" class="btn btn--fantasma btn--ver" data-ver-clave aria-controls="clave" aria-pressed="false" hidden>Ver</button>
      </div>
    </div>
    <button type="submit" class="btn btn--principal" data-ocupado="Entrando…">Entrar</button>
  </form>
  <p><a class="enlace-grande" href="../index.php">Volver a la web</a></p>
</main>
<?php include __DIR__ . '/../inc/plantillas/toast.php'; ?>
</body>
</html>
