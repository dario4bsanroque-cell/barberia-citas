<?php
/*
 * Portada pública: titular, botón de reserva, servicios y precios, horario.
 */
require __DIR__ . '/inc/arranque.php';

$servicios = servicios_activos();
$horario = resumen_horario();
$estadoHoy = estado_hoy();

$titulo = 'Barbería Contrapelo · Reserva tu cita en Sevilla';
$enlaceCabecera = ['cancelar.php', 'Mi cita'];
include __DIR__ . '/inc/plantillas/cabecera-publica.php';
?>
<div class="contenedor portada">
  <section class="portada__intro pila">
    <h1 class="titular titular--xxl">Pide tu hora.<br> Llega y siéntate.</h1>
    <p class="entradilla">Corte, barba y afeitado a navaja en <?= e(DIRECCION) ?>.</p>
    <a class="btn btn--reserva btn--grande" href="reservar.php">Reservar cita</a>
    <p><a class="enlace-grande" href="cancelar.php">Ya tengo cita: cambiarla o cancelarla</a></p>
  </section>

  <div class="portada__info">
    <section class="bloque" aria-labelledby="t-servicios">
      <h2 id="t-servicios" class="titulo-seccion">Servicios y precios</h2>
      <?php if ($servicios): ?>
        <ul class="precios">
          <?php foreach ($servicios as $s): ?>
            <li class="precios__fila">
              <span class="precios__nombre"><?= e($s['nombre']) ?></span>
              <span class="precios__dur"><?= (int) $s['duracion_min'] ?> min</span>
              <span class="precios__precio"><?= e(dinero($s['precio_cent'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p>Estamos preparando la lista de servicios.</p>
      <?php endif; ?>
    </section>

    <section class="bloque" aria-labelledby="t-horario">
      <h2 id="t-horario" class="titulo-seccion">Cuándo abrimos</h2>
      <dl class="horario">
        <?php foreach ($horario['abiertos'] as $linea): ?>
          <div class="horario__fila">
            <dt><?= e($linea['dias']) ?></dt>
            <dd><?= e($linea['horas']) ?></dd>
          </div>
        <?php endforeach; ?>
        <?php if ($horario['cerrados'] !== ''): ?>
          <div class="horario__fila">
            <dt><?= e($horario['cerrados']) ?></dt>
            <dd>cerrado</dd>
          </div>
        <?php endif; ?>
      </dl>
      <p class="estado-hoy<?= $estadoHoy['abierto'] ? ' estado-hoy--abierto' : '' ?>"><?= e($estadoHoy['texto']) ?></p>
    </section>
  </div>
</div>
<?php include __DIR__ . '/inc/plantillas/pie-publico.php'; ?>
