<?php
/*
 * Asistente de reserva en 4 pasos.
 * Pasos 1-3 por GET (servicio, barbero, fecha, hora): se pueden compartir y el «Atrás»
 * del navegador funciona. Solo el paso 4 hace POST (con CSRF) y crea la cita.
 */
require __DIR__ . '/inc/arranque.php';

$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$entrada = $esPost ? $_POST : $_GET;

// ---------------------------------------------------------------- Parámetros
$servicios = servicios_activos();
$barberos = barberos_reservables();

$servicioId = param_int($entrada, 'servicio', 0);
$servicio = $servicios[$servicioId] ?? null;

$barberoId = param_int($entrada, 'barbero', -1);
$barberoValido = $barberoId === 0 || isset($barberos[$barberoId]);
$nombreBarbero = $barberoId > 0 && isset($barberos[$barberoId]) ? $barberos[$barberoId]['nombre'] : 'Cualquiera';

$fecha = param_texto($entrada, 'fecha');
$fecha = fecha_reservable($fecha) ? $fecha : null;
$hora = param_texto($entrada, 'hora');
$hora = hora_valida($hora) ? $hora : null;

// Paso máximo al que se puede llegar con lo que viene en la URL
$maximo = 1;
if ($servicio) {
    $maximo = 2;
    if ($barberoValido) {
        $maximo = 3;
        if ($fecha && $hora && hora_en_horario($fecha, $hora, (int) $servicio['duracion_min'])) {
            $maximo = 4;
        }
    }
}
$paso = max(1, min(param_int($entrada, 'paso', $maximo), $maximo));

$duracion = $servicio ? (int) $servicio['duracion_min'] : 0;
$urlPaso3 = url_reserva(3, ['servicio' => $servicioId, 'barbero' => max(0, $barberoId), 'fecha' => $fecha]);
$avisoOcupada = 'Esa hora se acaba de ocupar. Elige otra, te hemos guardado el día.';

// En el paso 4 (GET) comprobamos que la hora sigue libre de verdad
if ($paso === 4 && !$esPost) {
    $dia = huecos_del_dia($duracion, $barberoId, $fecha);
    if (!isset($dia['libres'][$hora])) {
        flash('error', $avisoOcupada);
        redirigir($urlPaso3);
    }
}

// ---------------------------------------------------------------- POST: crear la cita
$errores = [];
$valores = ['nombre' => '', 'telefono' => '', 'nota' => ''];

if ($esPost) {
    if ($paso !== 4) {
        flash('error', $avisoOcupada);
        redirigir($maximo >= 3 ? $urlPaso3 : 'reservar.php');
    }
    $urlPaso4 = url_reserva(4, ['servicio' => $servicioId, 'barbero' => $barberoId, 'fecha' => $fecha, 'hora' => $hora]);
    csrf_o_volver($urlPaso4);

    $valores['nombre'] = preg_replace('/\s+/u', ' ', param_texto($_POST, 'nombre'));
    $valores['telefono'] = param_texto($_POST, 'telefono');
    $valores['nota'] = param_texto($_POST, 'nota');

    if ($valores['nombre'] === '') {
        $errores['nombre'] = 'Escribe tu nombre para saber a quién llamamos.';
    } elseif (longitud($valores['nombre']) > 80) {
        $errores['nombre'] = 'El nombre puede tener hasta 80 caracteres.';
    }
    $telefono = tel_normalizar($valores['telefono']);
    if ($telefono === '') {
        $errores['telefono'] = 'Escribe un móvil de 9 cifras, por ejemplo 600 000 000.';
    }
    if (longitud($valores['nota']) > 200) {
        $errores['nota'] = 'La nota puede tener hasta 200 caracteres.';
    }

    if (!$errores) {
        $resultado = crear_cita($servicio, $barberoId, $fecha, $hora, $valores['nombre'], $telefono, $valores['nota']);
        if ($resultado['ok']) {
            redirigir('cita.php?t=' . $resultado['token']);
        }
        if ($resultado['motivo'] === 'ocupada') {
            flash('error', $avisoOcupada);
            redirigir($urlPaso3);
        }
        $errores['general'] = 'No hemos podido guardar la cita. Inténtalo otra vez en un momento.';
    }
    http_response_code(422);
}

// ---------------------------------------------------------------- Datos del paso 3
if ($paso === 3) {
    $desde = hoy();
    $rango = huecos_rango($duracion, $barberoId, $desde, sumar_dias($desde, DIAS_VISTA));
    $primeroLibre = null;
    foreach ($rango as $f => $d) {
        if ($d['estado'] === 'libre') {
            $primeroLibre = $f;
            break;
        }
    }
    if ($fecha === null || !isset($rango[$fecha])) {
        $fecha = $primeroLibre ?? $desde; // al cargar: el primer día con huecos
    }
    $siguiente = siguiente_libre($rango, $fecha);
}

// ---------------------------------------------------------------- Cabecera
$titulos = [1 => '¿Qué te hacemos?', 2 => '¿Con quién?', 3 => '¿Qué día y a qué hora?', 4 => 'Ya casi está'];
$titulo = $titulos[$paso] . ' · Reserva en ' . NOMBRE_NEGOCIO;
$atras = [
    1 => 'index.php',
    2 => url_reserva(1),
    3 => url_reserva(2, ['servicio' => $servicioId]),
    4 => $urlPaso3,
][$paso];
$poste = $paso;
include __DIR__ . '/inc/plantillas/cabecera-publica.php';
?>
<div class="contenedor pila paso">
  <p class="paso__texto">Paso <?= $paso ?> de 4</p>
  <h1 class="titulo-pantalla"><?= e($titulos[$paso]) ?></h1>

<?php if ($paso === 1): /* ======================== PASO 1: SERVICIO */ ?>
  <?php if (!$servicios): ?>
    <?= vacio('Ahora mismo no hay servicios para reservar. Escríbenos por WhatsApp y te buscamos hueco.') ?>
  <?php else: ?>
    <form method="get" action="reservar.php" class="opciones">
      <input type="hidden" name="paso" value="2">
      <?php foreach ($servicios as $s): ?>
        <button class="opcion" type="submit" name="servicio" value="<?= (int) $s['id'] ?>">
          <span class="opcion__nombre"><?= e($s['nombre']) ?></span>
          <span class="opcion__precio"><?= e(dinero($s['precio_cent'])) ?></span>
          <span class="opcion__meta"><?= (int) $s['duracion_min'] ?> min</span>
          <?php if ((int) $s['destacado'] === 1): ?>
            <span class="opcion__nota">El que más se pide</span>
          <?php endif; ?>
        </button>
      <?php endforeach; ?>
    </form>
  <?php endif; ?>

<?php elseif ($paso === 2): /* ======================== PASO 2: BARBERO */ ?>
  <div class="resumen">
    <p class="resumen__texto"><?= e($servicio['nombre']) ?> · <?= $duracion ?> min · <?= e(dinero($servicio['precio_cent'])) ?></p>
    <a class="resumen__cambiar" href="<?= e(url_reserva(1)) ?>">Cambiar<span class="sr"> el servicio</span></a>
  </div>
  <form method="get" action="reservar.php" class="opciones">
    <input type="hidden" name="paso" value="3">
    <input type="hidden" name="servicio" value="<?= $servicioId ?>">
    <button class="opcion opcion--barbero" type="submit" name="barbero" value="0">
      <span class="monograma monograma--todos" aria-hidden="true"><?= icono('servicios') ?></span>
      <span class="opcion__nombre">Cualquiera</span>
      <span class="opcion__meta">Te damos la primera hora libre de cualquier barbero</span>
    </button>
    <?php foreach ($barberos as $b): ?>
      <button class="opcion opcion--barbero" type="submit" name="barbero" value="<?= (int) $b['id'] ?>">
        <?= monograma($b['nombre']) ?>
        <span class="opcion__nombre"><?= e($b['nombre']) ?></span>
        <?php if ((string) $b['especialidad'] !== ''): ?>
          <span class="opcion__meta"><?= e($b['especialidad']) ?></span>
        <?php endif; ?>
      </button>
    <?php endforeach; ?>
  </form>

<?php elseif ($paso === 3): /* ======================== PASO 3: DÍA Y HORA */ ?>
  <div class="resumen">
    <p class="resumen__texto"><?= e($servicio['nombre']) ?> · <?= e($nombreBarbero) ?></p>
    <a class="resumen__cambiar" href="<?= e(url_reserva(2, ['servicio' => $servicioId])) ?>">Cambiar<span class="sr"> el barbero</span></a>
  </div>

  <?php if ($primeroLibre === null): ?>
    <?php if ($barberoId > 0): ?>
      <?= vacio('No nos quedan horas en las próximas semanas con este barbero.', url_reserva(3, ['servicio' => $servicioId, 'barbero' => 0]), 'Probar con cualquiera') ?>
    <?php else: ?>
      <?= vacio('No nos quedan horas en las próximas semanas. Escríbenos por WhatsApp y lo vemos.') ?>
    <?php endif; ?>
  <?php else:
      $baseDia = ['servicio' => $servicioId, 'barbero' => $barberoId];
      $diaSel = $rango[$fecha];
  ?>
    <h2 class="subtitulo" id="mes"><?= e(mes_anio($fecha)) ?></h2>
    <ul class="dias" aria-label="Días">
      <?php $i = 0; foreach ($rango as $f => $d):
          $nombreCorto = $i === 0 ? 'hoy' : ($i === 1 ? 'mañana' : DIAS_CORTOS[dia_semana($f)]);
          $etiquetaEstado = ['cerrado' => 'Cerrado', 'lleno' => 'Lleno', 'no_trabaja' => 'No está', 'libre' => ''][$d['estado']];
          $i++;
      ?>
        <li>
          <?php if ($d['estado'] === 'cerrado'): ?>
            <span class="dia dia--cerrado" aria-disabled="true">
              <span class="dia__nombre"><?= e($nombreCorto) ?></span>
              <span class="dia__num"><?= (int) substr($f, 8, 2) ?></span>
              <span class="dia__estado">Cerrado</span>
            </span>
          <?php else: ?>
            <a class="dia<?= $f === $fecha ? ' dia--activo' : '' ?>" href="<?= e(url_reserva(3, $baseDia + ['fecha' => $f])) ?>"
               data-fecha="<?= e($f) ?>"<?= $f === $fecha ? ' aria-current="date"' : '' ?>>
              <span class="dia__nombre"><?= e($nombreCorto) ?></span>
              <span class="dia__num"><?= (int) substr($f, 8, 2) ?></span>
              <span class="sr">, <?= e(fecha_larga($f)) ?></span>
              <?php if ($etiquetaEstado !== ''): ?><span class="dia__estado"><?= e($etiquetaEstado) ?></span><?php endif; ?>
            </a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <div id="zona-huecos" class="zona-huecos"
         data-api="<?= e('api/huecos.php?' . http_build_query($baseDia)) ?>"
         data-paso3="<?= e(url_reserva(3, $baseDia)) ?>"
         data-paso4="<?= e(url_reserva(4, $baseDia)) ?>">
      <div class="poste poste--carga" id="poste-huecos" hidden><div class="poste__relleno poste__relleno--100"></div></div>
      <div id="huecos" class="huecos" aria-live="polite">
        <?php if ($diaSel['estado'] === 'libre'): ?>
          <?php foreach (['manana' => 'Mañana', 'tarde' => 'Tarde'] as $clave => $nombreGrupo): ?>
            <?php if ($diaSel[$clave]): ?>
              <h3 class="subtitulo"><?= e($nombreGrupo) ?></h3>
              <ul class="chips">
                <?php foreach ($diaSel[$clave] as $h): ?>
                  <li><a class="chip" href="<?= e(url_reserva(4, $baseDia + ['fecha' => $fecha, 'hora' => $h])) ?>"><?= e($h) ?></a></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: $mensaje = mensaje_dia($diaSel['estado'], $siguiente, $nombreBarbero); ?>
          <div class="aviso">
            <p><?= e($mensaje['texto']) ?></p>
            <?php if ($mensaje['boton'] !== null): ?>
              <a class="btn btn--secundario btn--auto" data-fecha="<?= e($siguiente) ?>"
                 href="<?= e(url_reserva(3, $baseDia + ['fecha' => $siguiente])) ?>"><?= e($mensaje['boton']) ?></a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

<?php else: /* ======================== PASO 4: TUS DATOS */
    $campos = [
        'nombre'   => ['etiqueta' => 'Tu nombre'],
        'telefono' => ['etiqueta' => 'Tu móvil', 'ayuda' => 'Solo para avisarte de tu cita.'],
        'nota'     => ['etiqueta' => 'Nota para el barbero (opcional)', 'ayuda' => 'Ej.: «Vengo con mi hijo».'],
    ];
    $primerError = null;
    foreach (array_keys($campos) as $c) {
        if (isset($errores[$c])) {
            $primerError = $c;
            break;
        }
    }
    // Atributos de accesibilidad de cada campo (ayuda + error)
    $attrs = function (string $campo) use ($errores, $campos, $primerError): string {
        $ids = [];
        if (isset($campos[$campo]['ayuda'])) {
            $ids[] = 'ayuda-' . $campo;
        }
        if (isset($errores[$campo])) {
            $ids[] = 'error-' . $campo;
        }
        $html = $ids ? ' aria-describedby="' . implode(' ', $ids) . '"' : '';
        if (isset($errores[$campo])) {
            $html .= ' aria-invalid="true"';
        }
        if ($primerError === $campo) {
            $html .= ' autofocus';
        }
        return $html;
    };
?>
  <div class="resumen resumen--cita">
    <div>
      <p class="resumen__fecha"><?= e(mayuscula_inicial(fecha_larga($fecha))) ?></p>
      <p class="resumen__texto"><?= e($hora) ?> · <?= e($servicio['nombre']) ?> · <?= e(dinero($servicio['precio_cent'])) ?></p>
      <p class="resumen__texto"><?= $barberoId > 0 ? 'Con ' . e($nombreBarbero) : 'Con el primer barbero libre' ?></p>
    </div>
    <a class="resumen__cambiar" href="<?= e($urlPaso3) ?>">Cambiar<span class="sr"> el día o la hora</span></a>
  </div>

  <?php if (isset($errores['general'])): ?>
    <p class="aviso aviso--error" role="alert"><?= e($errores['general']) ?></p>
  <?php endif; ?>

  <form method="post" action="reservar.php" class="formulario pila" novalidate>
    <?= csrf_campo() ?>
    <input type="hidden" name="paso" value="4">
    <input type="hidden" name="servicio" value="<?= $servicioId ?>">
    <input type="hidden" name="barbero" value="<?= $barberoId ?>">
    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <input type="hidden" name="hora" value="<?= e($hora) ?>">

    <div class="campo<?= isset($errores['nombre']) ? ' campo--error' : '' ?>">
      <label for="nombre">Tu nombre</label>
      <input id="nombre" name="nombre" type="text" autocomplete="name" maxlength="80" required
             value="<?= e($valores['nombre']) ?>"<?= $attrs('nombre') ?>>
      <?php if (isset($errores['nombre'])): ?><p class="campo__error" id="error-nombre"><?= e($errores['nombre']) ?></p><?php endif; ?>
    </div>

    <div class="campo<?= isset($errores['telefono']) ? ' campo--error' : '' ?>">
      <label for="telefono">Tu móvil</label>
      <input id="telefono" name="telefono" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" required
             value="<?= e($valores['telefono']) ?>"<?= $attrs('telefono') ?>>
      <p class="campo__ayuda" id="ayuda-telefono">Solo para avisarte de tu cita.</p>
      <?php if (isset($errores['telefono'])): ?><p class="campo__error" id="error-telefono"><?= e($errores['telefono']) ?></p><?php endif; ?>
    </div>

    <div class="campo<?= isset($errores['nota']) ? ' campo--error' : '' ?>">
      <label for="nota">Nota para el barbero (opcional)</label>
      <textarea id="nota" name="nota" rows="3" maxlength="200"<?= $attrs('nota') ?>><?= e($valores['nota']) ?></textarea>
      <p class="campo__ayuda" id="ayuda-nota">Ej.: «Vengo con mi hijo».</p>
      <?php if (isset($errores['nota'])): ?><p class="campo__error" id="error-nota"><?= e($errores['nota']) ?></p><?php endif; ?>
    </div>

    <div class="accion-fija">
      <button type="submit" class="btn btn--principal" data-ocupado="Reservando…">Confirmar cita</button>
    </div>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/inc/plantillas/pie-publico.php'; ?>
