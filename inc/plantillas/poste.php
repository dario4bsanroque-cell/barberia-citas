<?php
/*
 * La barra-poste: progreso de la reserva y, la misma pieza, indicador de carga.
 * Variable de entrada $poste:
 *   1..4       -> paso del asistente (25 %, 50 %, 75 %, 100 %)
 *   'final'    -> confirmación: 100 % con un único barrido rápido
 *   'cargando' -> barra de carga oculta que muestra app.js mientras espera
 */
$nombresPaso = [1 => 'servicio', 2 => 'barbero', 3 => 'día y hora', 4 => 'tus datos'];

if (is_int($poste) && isset($nombresPaso[$poste])): ?>
<div class="poste" role="progressbar" aria-label="Progreso de la reserva" aria-valuemin="1" aria-valuemax="4"
     aria-valuenow="<?= $poste ?>" aria-valuetext="Paso <?= $poste ?> de 4: <?= e($nombresPaso[$poste]) ?>">
  <div class="poste__relleno poste__relleno--<?= $poste * 25 ?>"></div>
</div>
<?php elseif ($poste === 'final'): ?>
<div class="poste poste--final" role="progressbar" aria-label="Progreso de la reserva" aria-valuemin="1" aria-valuemax="4"
     aria-valuenow="4" aria-valuetext="Cita reservada">
  <div class="poste__relleno poste__relleno--100"></div>
</div>
<?php elseif ($poste === 'cargando'): ?>
<div class="poste poste--carga" id="poste-carga" hidden>
  <div class="poste__relleno poste__relleno--100"></div>
</div>
<?php endif; ?>
