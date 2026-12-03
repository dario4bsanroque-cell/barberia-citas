<?php
/*
 * Cambiar o cancelar una cita: con el token del enlace o con código + móvil.
 * Límite: INTENTOS_MAX búsquedas fallidas por IP cada INTENTOS_VENTANA_MIN minutos.
 * Se puede cancelar hasta CANCELAR_HASTA_MIN minutos antes.
 */
require __DIR__ . '/inc/arranque.php';
sin_cache();

$error = null;
$valores = ['codigo' => '', 'telefono' => ''];

/** Qué se puede hacer con una cita: 'confirmar', 'ya_cancelada', 'pasada' o 'fuera_plazo'. */
function situacion_cita(array $cita): string
{
    if ($cita['estado'] === 'cancelada') {
        return 'ya_cancelada';
    }
    $inicio = strtotime($cita['inicio']);
    if ($cita['estado'] !== 'pendiente' || $inicio <= time()) {
        return 'pasada';
    }
    if ($inicio - time() < CANCELAR_HASTA_MIN * 60) {
        return 'fuera_plazo';
    }
    return 'confirmar';
}

// ---------------------------------------------------------------- POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = param_texto($_POST, 'accion');

    if ($accion === 'buscar') {
        csrf_o_volver('cancelar.php');
        $valores['codigo'] = mayus(preg_replace('/[\s\-]/', '', param_texto($_POST, 'codigo')));
        $valores['telefono'] = param_texto($_POST, 'telefono');
        $telefono = tel_normalizar($valores['telefono']);

        if (intentos_superados('cancelar')) {
            $error = 'Demasiados intentos. Espera 15 minutos y vuelve a probar.';
        } else {
            $cita = null;
            if (preg_match('/^[A-Z2-9]{6}$/', $valores['codigo']) && $telefono !== '') {
                $st = db()->prepare('SELECT c.token FROM citas c JOIN clientes cl ON cl.id = c.cliente_id
                                     WHERE c.codigo = ? AND cl.telefono = ?');
                $st->execute([$valores['codigo'], $telefono]);
                $cita = $st->fetch() ?: null;
            }
            if ($cita === null) {
                registrar_intento('cancelar');
                $error = 'No encontramos ninguna cita con ese código y ese móvil. Revisa los dos.';
            } else {
                redirigir('cancelar.php?t=' . $cita['token']);
            }
        }
        http_response_code($error !== null ? 422 : 200);
    } elseif ($accion === 'cancelar') {
        $token = param_texto($_POST, 't');
        csrf_o_volver('cancelar.php?t=' . rawurlencode($token));
        $cita = cita_por_token($token);
        if ($cita === null) {
            redirigir('cancelar.php');
        }
        if (situacion_cita($cita) === 'confirmar' && cambiar_estado((int) $cita['id'], 'cancelada', 'cliente')) {
            $_SESSION['cancelada_ok'] = true;
            redirigir('cancelar.php?hecho=1');
        }
        redirigir('cancelar.php?t=' . $cita['token']);
    }
}

// ---------------------------------------------------------------- Qué vista toca
$vista = 'buscar';
$cita = null;
if (isset($_GET['hecho']) && !empty($_SESSION['cancelada_ok'])) {
    unset($_SESSION['cancelada_ok']);
    $vista = 'hecho';
} elseif (isset($_GET['t']) && $error === null) {
    $cita = cita_por_token(param_texto($_GET, 't'));
    if ($cita !== null) {
        $vista = situacion_cita($cita);
    } else {
        $error = 'No encontramos ninguna cita con ese enlace. Búscala con tu código y tu móvil.';
    }
}

$h1 = [
    'buscar' => 'Cambiar o cancelar tu cita',
    'confirmar' => '¿Cancelamos tu cita?',
    'hecho' => 'Cita cancelada',
    'ya_cancelada' => 'Esta cita ya estaba cancelada.',
    'pasada' => 'Esta cita ya pasó.',
    'fuera_plazo' => 'Queda muy poco para tu cita',
][$vista];

$titulo = $h1 . ' · ' . NOMBRE_NEGOCIO;
$sinIndexar = true;
$atras = $cita !== null ? 'cita.php?t=' . $cita['token'] : 'index.php';
include __DIR__ . '/inc/plantillas/cabecera-publica.php';
?>
<div class="contenedor pila estrecho">
  <h1 class="titulo-pantalla"><?= e($h1) ?></h1>

  <?php if ($cita !== null): ?>
    <div class="resumen resumen--cita">
      <div>
        <p class="resumen__fecha"><?= e(mayuscula_inicial(fecha_larga(substr($cita['inicio'], 0, 10)))) ?>, <?= e(hora_de($cita['inicio'])) ?></p>
        <p class="resumen__texto"><?= e($cita['servicio']) ?> con <?= e($cita['barbero']) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($vista === 'buscar'): ?>
    <p>Escribe el código que te dimos y tu móvil.</p>
    <?php if ($error !== null): ?><p class="aviso aviso--error" role="alert" id="error-buscar"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="cancelar.php" class="formulario pila" novalidate>
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="buscar">
      <div class="campo<?= $error !== null ? ' campo--error' : '' ?>">
        <label for="codigo">Código</label>
        <input id="codigo" name="codigo" type="text" class="codigo" autocomplete="off" autocapitalize="characters"
               spellcheck="false" maxlength="8" required value="<?= e($valores['codigo']) ?>"
               <?= $error !== null ? 'aria-invalid="true" aria-describedby="error-buscar" autofocus' : '' ?>>
      </div>
      <div class="campo<?= $error !== null ? ' campo--error' : '' ?>">
        <label for="telefono">Tu móvil</label>
        <input id="telefono" name="telefono" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" required
               value="<?= e($valores['telefono']) ?>">
      </div>
      <button type="submit" class="btn btn--principal" data-ocupado="Buscando…">Buscar mi cita</button>
    </form>
    <p class="texto-secundario">Para cambiar de hora, cancela esta y reserva otra. Tardas un minuto.</p>

  <?php elseif ($vista === 'confirmar'): ?>
    <form method="post" action="cancelar.php" class="botonera">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="cancelar">
      <input type="hidden" name="t" value="<?= e($cita['token']) ?>">
      <button type="submit" class="btn btn--peligro-relleno" data-ocupado="Cancelando…">Sí, cancelar cita</button>
      <a class="btn btn--secundario" href="cita.php?t=<?= e($cita['token']) ?>">No, la mantengo</a>
    </form>
    <p class="texto-secundario">Para cambiar de hora, cancela esta y reserva otra. Tardas un minuto.</p>

  <?php elseif ($vista === 'hecho'): ?>
    <p>Cita cancelada. El hueco queda libre para otro.</p>
    <a class="btn btn--reserva" href="reservar.php">Reservar otra cita</a>

  <?php elseif ($vista === 'fuera_plazo'): ?>
    <p>Queda muy poco para tu cita. Escríbenos por WhatsApp y lo vemos.</p>
    <a class="btn btn--wa" target="_blank" rel="noopener"
       href="<?= e(wa_link(WHATSAPP_BARBERIA, 'Hola, ' . NOMBRE_CORTO . '. No voy a poder ir a mi cita de las ' . hora_de($cita['inicio']) . '. Código: ' . $cita['codigo'] . '.')) ?>">
      <?= icono('wa') ?>Escribir por WhatsApp<span class="sr"> (se abre WhatsApp)</span></a>

  <?php else: /* ya_cancelada o pasada */ ?>
    <a class="btn btn--reserva" href="reservar.php">Reservar otra cita</a>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/inc/plantillas/pie-publico.php'; ?>
