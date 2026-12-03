<?php
/*
 * Detalle de una cita. Con JS se carga en la hoja inferior (?parcial=1);
 * sin JS es una página normal.
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_login();

$id = param_int($_GET, 'id', 0);
$st = db()->prepare('SELECT c.*, cl.id AS cliente_id, cl.nombre AS cliente, cl.telefono, cl.notas,
                            s.nombre AS servicio, b.nombre AS barbero
                     FROM citas c
                     JOIN clientes cl ON cl.id = c.cliente_id
                     JOIN servicios s ON s.id = c.servicio_id
                     JOIN barberos b ON b.id = c.barbero_id
                     WHERE c.id = ?');
$st->execute([$id]);
$c = $st->fetch();

if (!$c) {
    http_response_code(404);
    if (es_parcial()) {
        echo '<h2 id="hoja-titulo">No encontramos esa cita.</h2>';
        exit;
    }
    flash('error', 'No encontramos esa cita.');
    redirigir('agenda.php');
}

$fecha = substr($c['inicio'], 0, 10);
$volver = 'agenda.php?' . http_build_query(['fecha' => $fecha]) . '#cita-' . (int) $c['id'];
$sinMarcar = $c['estado'] === 'pendiente' && strtotime($c['inicio']) < time();

/** Contenido de la ficha de la cita (h1 en página, h2 dentro de la hoja). */
$pintar = function (string $etiquetaTitulo) use ($c, $fecha, $volver, $sinMarcar): void {
    ?>
    <div class="pila detalle-cita">
      <<?= $etiquetaTitulo ?> id="hoja-titulo" class="titulo-pantalla"><?= e($c['cliente']) ?></<?= $etiquetaTitulo ?>>
      <p class="detalle-cita__fecha"><?= e(mayuscula_inicial(fecha_larga($fecha))) ?> · <?= e(hora_de($c['inicio'])) ?>–<?= e(hora_de($c['fin'])) ?></p>
      <p><?= e($c['servicio']) ?> · <?= e($c['barbero']) ?> · <?= e(dinero($c['precio_cent'])) ?></p>
      <p><?= chip_estado($c['estado'], $c['cancelada_por'], $sinMarcar) ?></p>
      <p><a class="enlace-grande" href="tel:+<?= e($c['telefono']) ?>"><?= icono('tel') ?> <?= e(tel_mostrar($c['telefono'])) ?></a></p>
      <?php if ((string) $c['nota_cliente'] !== ''): ?>
        <div><h3 class="subtitulo">Nota del cliente</h3><p class="cita__nota">«<?= e($c['nota_cliente']) ?>»</p></div>
      <?php endif; ?>
      <?php if ((string) $c['notas'] !== ''): ?>
        <div><h3 class="subtitulo">Notas de la ficha</h3><p class="texto-notas"><?= nl2br(e($c['notas'])) ?></p></div>
      <?php endif; ?>
      <p class="texto-secundario">Código <span class="codigo"><?= e($c['codigo']) ?></span></p>
      <?= acciones_cita($c, $volver) ?>
      <a class="btn btn--secundario" href="cliente.php?id=<?= (int) $c['cliente_id'] ?>">Ver ficha</a>
    </div>
    <?php
};

if (es_parcial()) {
    $pintar('h2');
    exit;
}

$titulo = 'Cita de ' . primer_nombre($c['cliente']);
$activo = 'agenda';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<p><a class="btn btn--fantasma" href="<?= e($volver) ?>">Atrás</a></p>
<?php $pintar('h1'); ?>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
