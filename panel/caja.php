<?php
/*
 * Caja del día: solo cuentan las citas hechas, con el precio guardado en cada cita.
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_login();
$pdo = db();

$fecha = param_texto($_GET, 'fecha');
if (!fecha_valida($fecha)) {
    $fecha = hoy();
}
$desde = $fecha . ' 00:00:00';
$hasta = sumar_dias($fecha, 1) . ' 00:00:00';

$st = $pdo->prepare("SELECT s.nombre, COUNT(*) AS n, SUM(c.precio_cent) AS total
                     FROM citas c JOIN servicios s ON s.id = c.servicio_id
                     WHERE c.estado = 'hecha' AND c.inicio >= ? AND c.inicio < ?
                     GROUP BY s.id, s.nombre ORDER BY total DESC");
$st->execute([$desde, $hasta]);
$porServicio = $st->fetchAll();

$st = $pdo->prepare("SELECT b.nombre, COUNT(*) AS n, SUM(c.precio_cent) AS total
                     FROM citas c JOIN barberos b ON b.id = c.barbero_id
                     WHERE c.estado = 'hecha' AND c.inicio >= ? AND c.inicio < ?
                     GROUP BY b.id, b.nombre ORDER BY total DESC");
$st->execute([$desde, $hasta]);
$porBarbero = $st->fetchAll();

$st = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE estado = 'no_presentado' AND inicio >= ? AND inicio < ?");
$st->execute([$desde, $hasta]);
$noVinieron = (int) $st->fetchColumn();

$total = 0;
$servicios = 0;
foreach ($porServicio as $f) {
    $total += (int) $f['total'];
    $servicios += (int) $f['n'];
}

$esHoy = $fecha === hoy();
$cuando = $esHoy ? 'hoy' : 'el ' . dia_y_numero($fecha);
$urlDia = function (string $f): string {
    return 'caja.php?' . http_build_query(['fecha' => $f]);
};

/** Tabla con barra proporcional (SVG, sin estilos en línea). */
function tabla_caja(string $caption, string $columna, array $filas): void
{
    $maximo = max(array_merge([1], array_map(function ($f) { return (int) $f['total']; }, $filas)));
    ?>
    <table class="tabla tabla--caja">
      <caption class="sr"><?= e($caption) ?></caption>
      <thead><tr><th scope="col"><?= e($columna) ?></th><th scope="col" class="num">Nº</th><th scope="col" class="num">Importe</th></tr></thead>
      <tbody>
        <?php foreach ($filas as $f): $ancho = (int) round((int) $f['total'] * 100 / $maximo); ?>
          <tr>
            <th scope="row">
              <?= e($f['nombre']) ?>
              <svg class="barra" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect width="<?= $ancho ?>" height="4" rx="1"/></svg>
            </th>
            <td class="num"><?= (int) $f['n'] ?></td>
            <td class="num"><?= e(dinero($f['total'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
}

$titulo = 'Caja';
$activo = 'caja';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<h1 class="sr">Caja</h1>

<div class="navdia">
  <a class="btn-icono" href="<?= e($urlDia(sumar_dias($fecha, -1))) ?>" aria-label="Día anterior"><?= icono('izq') ?></a>
  <p class="navdia__fecha"><?= e(fecha_agenda($fecha)) ?></p>
  <a class="btn-icono" href="<?= e($urlDia(sumar_dias($fecha, 1))) ?>" aria-label="Día siguiente"><?= icono('der') ?></a>
  <?php if (!$esHoy): ?><a class="btn btn--fantasma" href="caja.php">Hoy</a><?php endif; ?>
</div>
<form method="get" action="caja.php" class="fila-form">
  <label class="sr" for="fecha-caja">Elegir día</label>
  <input id="fecha-caja" type="date" name="fecha" value="<?= e($fecha) ?>">
  <button type="submit" class="btn btn--secundario btn--auto">Ver día</button>
</form>

<?php if ($servicios === 0 && $noVinieron === 0): ?>
  <?= vacio('Aún no hay nada cobrado este día. Marca las citas como hechas en la Agenda.', 'agenda.php?' . http_build_query(['fecha' => $fecha]), 'Ir a la agenda') ?>
<?php else: ?>
  <section class="bloque">
    <p class="total__etiqueta">Cobrado <?= e($cuando) ?></p>
    <p class="total"><?= e(dinero($total)) ?></p>
    <p class="texto-secundario"><?= $servicios ?> <?= $servicios === 1 ? 'servicio' : 'servicios' ?> · <?= $noVinieron ?> <?= $noVinieron === 1 ? 'no vino' : 'no vinieron' ?></p>
  </section>

  <?php if ($porServicio): ?>
    <section class="bloque">
      <h2 class="titulo-seccion">Por servicio</h2>
      <?php tabla_caja('Cobrado por servicio', 'Servicio', $porServicio); ?>
    </section>
    <section class="bloque">
      <h2 class="titulo-seccion">Por barbero</h2>
      <?php tabla_caja('Cobrado por barbero', 'Barbero', $porBarbero); ?>
    </section>
  <?php endif; ?>
  <p class="nota-pie">Solo cuentan las citas hechas.</p>
<?php endif; ?>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
