<?php
/*
 * Confirmación y gestión de una cita por token (cita.php?t=TOKEN).
 * Quien tenga este enlace puede ver la cita y cancelarla.
 */
require __DIR__ . '/inc/arranque.php';
sin_cache();

$cita = cita_por_token(param_texto($_GET, 't'));

$sinIndexar = true;
$enlaceCabecera = ['cancelar.php', 'Mi cita'];

if ($cita === null) {
    http_response_code(404);
    $titulo = 'Cita no encontrada · ' . NOMBRE_NEGOCIO;
    include __DIR__ . '/inc/plantillas/cabecera-publica.php';
    echo '<div class="contenedor pila">';
    echo '<h1 class="titulo-pantalla">No encontramos esa cita</h1>';
    echo '<p>Revisa el enlace o búscala con tu código y tu móvil.</p>';
    echo '<a class="btn btn--principal" href="cancelar.php">Buscar mi cita</a>';
    echo '</div>';
    include __DIR__ . '/inc/plantillas/pie-publico.php';
    exit;
}

$fecha = substr($cita['inicio'], 0, 10);
$futura = strtotime($cita['inicio']) > time();
$pendiente = $cita['estado'] === 'pendiente' && $futura;

if ($pendiente) {
    $h1 = 'Cita reservada, ' . primer_nombre($cita['cliente']) . '.';
} elseif ($cita['estado'] === 'cancelada') {
    $h1 = 'Esta cita está cancelada.';
} else {
    $h1 = 'Esta cita ya pasó.';
}

$titulo = $h1 . ' · ' . NOMBRE_NEGOCIO;
$poste = $pendiente ? 'final' : null;
include __DIR__ . '/inc/plantillas/cabecera-publica.php';
?>
<div class="contenedor pila confirmacion">
  <h1 class="titulo-pantalla"><?= e($h1) ?></h1>

  <div class="tarjeta tarjeta--cita">
    <p class="tarjeta__fecha"><?= e(mayuscula_inicial(fecha_larga($fecha))) ?></p>
    <p class="tarjeta__hora<?= $cita['estado'] === 'cancelada' ? ' tachada' : '' ?>"><?= e(hora_de($cita['inicio'])) ?></p>
    <p><?= e($cita['servicio']) ?> · <?= (int) $cita['duracion_min'] ?> min · <?= e(dinero($cita['precio_cent'])) ?></p>
    <p>Con <?= e($cita['barbero']) ?></p>
    <p><?= e(DIRECCION) ?></p>
    <?php if (!$pendiente): ?><p><?= chip_estado($cita['estado'], $cita['cancelada_por']) ?></p><?php endif; ?>
    <div class="tarjeta__pie">
      <p>Tu código: <strong class="codigo"><?= e($cita['codigo']) ?></strong></p>
      <p class="texto-secundario">Lo necesitas para cancelar.</p>
    </div>
  </div>

  <?php if ($pendiente && $futura): ?>
    <p class="aviso">Guarda esta página: desde aquí puedes cancelar.</p>
    <div class="botonera">
      <a class="btn btn--wa" href="<?= e(wa_link(WHATSAPP_BARBERIA, texto_wa_barberia($cita))) ?>" target="_blank" rel="noopener">
        <?= icono('wa') ?>Enviar por WhatsApp<span class="sr"> (se abre WhatsApp)</span></a>
      <a class="btn btn--secundario" href="<?= e(wa_link('', texto_wa_mio($cita))) ?>" target="_blank" rel="noopener">
        Guardarla en mi WhatsApp<span class="sr"> (se abre WhatsApp)</span></a>
      <a class="btn btn--secundario" href="ics.php?t=<?= e($cita['token']) ?>"><?= icono('cal') ?>Añadir al calendario</a>
    </div>
    <p><a class="enlace-peligro" href="cancelar.php?t=<?= e($cita['token']) ?>">¿No puedes venir? Cancelar cita</a></p>
  <?php else: ?>
    <a class="btn btn--reserva" href="reservar.php">Reservar otra cita</a>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/inc/plantillas/pie-publico.php'; ?>
