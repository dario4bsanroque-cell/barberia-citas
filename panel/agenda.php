<?php
/*
 * Agenda del día: navegación por días y semana, filtro por barbero, citas con sus acciones.
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_login();
$pdo = db();

// ---------------------------------------------------------------- Parámetros
$fecha = param_texto($_GET, 'fecha');
if (!fecha_valida($fecha)) {
    $fecha = hoy();
}
$barberosActivos = $pdo->query('SELECT id, nombre FROM barberos WHERE activo = 1 ORDER BY orden, id')->fetchAll();
$idsBarberos = array_map('intval', array_column($barberosActivos, 'id'));

// Un barbero que no es admin ve por defecto sus citas
if (isset($_GET['barbero'])) {
    $filtro = param_int($_GET, 'barbero', 0);
} else {
    $filtro = $usuario['rol'] === 'admin' ? 0 : (int) $usuario['id'];
}
if ($filtro !== 0 && !in_array($filtro, $idsBarberos, true)) {
    $filtro = 0;
}
$nombreFiltro = '';
foreach ($barberosActivos as $b) {
    if ((int) $b['id'] === $filtro) {
        $nombreFiltro = $b['nombre'];
    }
}

$urlDia = function (string $f, ?int $barbero = null) use ($filtro): string {
    return 'agenda.php?' . http_build_query(['fecha' => $f, 'barbero' => $barbero ?? $filtro]);
};
$volver = $urlDia($fecha);

// ---------------------------------------------------------------- Citas del día
$sql = 'SELECT c.id, c.inicio, c.fin, c.estado, c.cancelada_por, c.nota_cliente, c.token, c.codigo, c.precio_cent,
               cl.id AS cliente_id, cl.nombre AS cliente, cl.telefono,
               s.nombre AS servicio, b.nombre AS barbero
        FROM citas c
        JOIN clientes cl ON cl.id = c.cliente_id
        JOIN servicios s ON s.id = c.servicio_id
        JOIN barberos b ON b.id = c.barbero_id
        WHERE c.inicio >= ? AND c.inicio < ?';
$datos = [$fecha . ' 00:00:00', sumar_dias($fecha, 1) . ' 00:00:00'];
if ($filtro > 0) {
    $sql .= ' AND c.barbero_id = ?';
    $datos[] = $filtro;
}
$st = $pdo->prepare($sql . ' ORDER BY c.inicio, b.orden');
$st->execute($datos);
$citas = $st->fetchAll();

$total = 0;
$hechas = 0;
$quedan = 0;
foreach ($citas as $c) {
    if ($c['estado'] !== 'cancelada') {
        $total++;
    }
    if ($c['estado'] === 'hecha') {
        $hechas++;
    }
    if ($c['estado'] === 'pendiente') {
        $quedan++;
    }
}

// ---------------------------------------------------------------- Semana (lunes a domingo)
$lunes = sumar_dias($fecha, 1 - dia_semana($fecha));
$sqlSemana = "SELECT DATE(inicio) AS dia, COUNT(*) AS n, MIN(inicio) AS primera, MAX(inicio) AS ultima
              FROM citas WHERE estado IN ('pendiente','hecha') AND inicio >= ? AND inicio < ?";
$datosSemana = [$lunes . ' 00:00:00', sumar_dias($lunes, 7) . ' 00:00:00'];
if ($filtro > 0) {
    $sqlSemana .= ' AND barbero_id = ?';
    $datosSemana[] = $filtro;
}
$st = $pdo->prepare($sqlSemana . ' GROUP BY DATE(inicio)');
$st->execute($datosSemana);
$semana = [];
foreach ($st as $f) {
    $semana[$f['dia']] = $f;
}

// Caja de hoy (columna de escritorio)
$st = $pdo->prepare("SELECT COALESCE(SUM(precio_cent), 0) FROM citas WHERE estado = 'hecha' AND inicio >= ? AND inicio < ?");
$st->execute([hoy() . ' 00:00:00', sumar_dias(hoy(), 1) . ' 00:00:00']);
$cajaHoy = (int) $st->fetchColumn();

$franjas = franjas_del_dia($fecha);
$esHoy = $fecha === hoy();

$titulo = 'Agenda';
$activo = 'agenda';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<h1 class="sr">Agenda</h1>

<div class="navdia">
  <a class="btn-icono" href="<?= e($urlDia(sumar_dias($fecha, -1))) ?>" aria-label="Día anterior"><?= icono('izq') ?></a>
  <p class="navdia__fecha"><?= e(fecha_agenda($fecha)) ?></p>
  <a class="btn-icono" href="<?= e($urlDia(sumar_dias($fecha, 1))) ?>" aria-label="Día siguiente"><?= icono('der') ?></a>
  <?php if (!$esHoy): ?><a class="btn btn--fantasma" href="<?= e($urlDia(hoy())) ?>">Hoy</a><?php endif; ?>
</div>

<ul class="semana" aria-label="Semana">
  <?php for ($i = 0; $i < 7; $i++):
      $f = sumar_dias($lunes, $i);
      $n = isset($semana[$f]) ? (int) $semana[$f]['n'] : 0;
      $abierto = dia_abierto($f);
      $marca = $abierto || $n > 0 ? (string) $n : '–';
      $descripcion = fecha_larga($f) . ': ' . ($abierto || $n > 0 ? $n . ($n === 1 ? ' cita' : ' citas') : 'cerrado');
  ?>
    <li>
      <a class="semana__dia<?= $f === $fecha ? ' semana__dia--activo' : '' ?>" href="<?= e($urlDia($f)) ?>"
         <?= $f === $fecha ? 'aria-current="date"' : '' ?> aria-label="<?= e($descripcion) ?>">
        <span class="semana__letra"><?= e(DIAS_INICIAL[$i + 1]) ?></span>
        <span class="semana__num"><?= e($marca) ?></span>
      </a>
    </li>
  <?php endfor; ?>
</ul>

<ul class="filtros" aria-label="Filtrar por barbero">
  <li><a class="filtro" href="<?= e($urlDia($fecha, 0)) ?>"<?= $filtro === 0 ? ' aria-current="true"' : '' ?>>Todos</a></li>
  <?php foreach ($barberosActivos as $b): ?>
    <li><a class="filtro" href="<?= e($urlDia($fecha, (int) $b['id'])) ?>"<?= $filtro === (int) $b['id'] ? ' aria-current="true"' : '' ?>><?= e($b['nombre']) ?></a></li>
  <?php endforeach; ?>
</ul>

<div class="agenda-rejilla">
  <section class="agenda-lista" aria-label="Citas del día">
    <?php if ($citas): ?>
      <p class="resumen-dia"><?= $total ?> <?= $total === 1 ? 'cita' : 'citas' ?> · <?= $hechas ?> <?= $hechas === 1 ? 'hecha' : 'hechas' ?> · <?= $quedan ?> <?= $quedan === 1 ? 'queda' : 'quedan' ?></p>
      <ol class="citas">
        <?php
        $ahora = time();
        $marcaAhora = !$esHoy; // si no es hoy, no se pinta la línea de «Ahora»
        $franjaActual = 0;
        foreach ($citas as $c):
            $inicioTs = strtotime($c['inicio']);
            // Separador de cierre de mediodía entre franjas
            while (isset($franjas[$franjaActual + 1]) && hora_de($c['inicio']) >= $franjas[$franjaActual + 1][0]):
                $franjaActual++; ?>
              <li class="separador"><span><?= e(hora_bonita($franjas[$franjaActual - 1][1])) ?> · cierre de mediodía</span></li>
            <?php endwhile;
            // Línea de la hora actual
            if (!$marcaAhora && $inicioTs > $ahora):
                $marcaAhora = true; ?>
              <li class="ahora"><span>Ahora · <?= e(date('H:i')) ?></span></li>
            <?php endif;
            $sinMarcar = $c['estado'] === 'pendiente' && $inicioTs < $ahora;
        ?>
          <li class="cita cita--<?= e($c['estado']) ?><?= $sinMarcar ? ' cita--sin-marcar' : '' ?>" id="cita-<?= (int) $c['id'] ?>">
            <p class="cita__horas<?= $c['estado'] === 'cancelada' ? ' tachada' : '' ?>">
              <span><?= e(hora_de($c['inicio'])) ?></span><span class="cita__fin"><?= e(hora_de($c['fin'])) ?></span>
            </p>
            <div class="cita__cuerpo">
              <a class="cita__nombre" href="cita.php?id=<?= (int) $c['id'] ?>" data-hoja><?= e($c['cliente']) ?></a>
              <p class="cita__meta"><?= e($c['servicio']) ?> · <?= e($c['barbero']) ?></p>
              <?php if ((string) $c['nota_cliente'] !== ''): ?>
                <p class="cita__nota">«<?= e($c['nota_cliente']) ?>»</p>
              <?php endif; ?>
              <p><?= chip_estado($c['estado'], $c['cancelada_por'], $sinMarcar) ?></p>
              <?= acciones_cita($c, $volver . '#cita-' . (int) $c['id']) ?>
            </div>
          </li>
        <?php endforeach; ?>
        <?php if (!$marcaAhora): ?>
          <li class="ahora"><span>Ahora · <?= e(date('H:i')) ?></span></li>
        <?php endif; ?>
      </ol>
    <?php elseif (!$franjas): ?>
      <?php $proximo = proximo_dia_abierto(sumar_dias($fecha, 1)); ?>
      <?= vacio('Este día está cerrado.', $proximo ? $urlDia($proximo) : null, $proximo ? 'Ir al próximo día abierto' : null) ?>
    <?php elseif ($filtro > 0): ?>
      <?= vacio($nombreFiltro . ' no tiene citas este día.', $urlDia($fecha, 0), 'Ver todos') ?>
    <?php else: ?>
      <?= vacio(($esHoy ? 'Hoy no hay citas todavía.' : 'Este día no hay citas todavía.') . ' Buen momento para un café.', $urlDia(sumar_dias($fecha, 1)), 'Ver mañana') ?>
    <?php endif; ?>
  </section>

  <aside class="agenda-lateral" aria-label="Resumen">
    <h2 class="titulo-seccion">Semana</h2>
    <table class="tabla tabla--semana">
      <caption class="sr">Citas de la semana por día</caption>
      <thead><tr><th scope="col">Día</th><th scope="col">Citas</th><th scope="col">Horas</th></tr></thead>
      <tbody>
        <?php for ($i = 0; $i < 7; $i++): $f = sumar_dias($lunes, $i); $fila = $semana[$f] ?? null; ?>
          <tr<?= $f === $fecha ? ' class="fila-activa"' : '' ?>>
            <th scope="row"><a href="<?= e($urlDia($f)) ?>"><?= e(mayuscula_inicial(DIAS_CORTOS[$i + 1])) ?> <?= (int) substr($f, 8, 2) ?></a></th>
            <td class="num"><?= $fila ? (int) $fila['n'] : (dia_abierto($f) ? '0' : '–') ?></td>
            <td class="num"><?= $fila ? e(hora_de($fila['primera']) . '–' . hora_de($fila['ultima'])) : '' ?></td>
          </tr>
        <?php endfor; ?>
      </tbody>
    </table>
    <p class="caja-mini">Caja de hoy <strong><?= e(dinero($cajaHoy)) ?></strong></p>
  </aside>
</div>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
