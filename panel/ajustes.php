<?php
/*
 * Ajustes (solo admin): barberos, horario de apertura y días cerrados.
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_admin();
$pdo = db();

$erroresBarbero = [];
$formBarbero = null;
$errorHorario = null;
$horarioForm = null;
$errorCierre = null;
$avisoCierre = null; // ['fecha', 'motivo', 'n'] cuando hay citas ese día
$valoresCierre = ['fecha' => '', 'motivo' => ''];

function barbero_por_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM barberos WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** ¿Es admin activo con acceso al panel? */
function es_admin_efectivo(array $b): bool
{
    return $b['rol'] === 'admin' && (int) $b['activo'] === 1 && (string) $b['usuario'] !== '';
}

// ================================================================ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_o_volver('ajustes.php');
    $accion = param_texto($_POST, 'accion');

    // ------------------------------------------------ Barbero
    if ($accion === 'barbero_guardar') {
        $id = param_int($_POST, 'id', 0);
        $actual = $id > 0 ? barbero_por_id($id) : null;
        if ($id > 0 && $actual === null) {
            redirigir('ajustes.php#barberos');
        }
        $dias = [];
        foreach ((array) ($_POST['dias'] ?? []) as $d) {
            if (is_string($d) && preg_match('/^[1-7]$/', $d)) {
                $dias[(int) $d] = (int) $d;
            }
        }
        ksort($dias);
        $formBarbero = [
            'id'           => $id,
            'nombre'       => preg_replace('/\s+/u', ' ', param_texto($_POST, 'nombre')),
            'especialidad' => param_texto($_POST, 'especialidad'),
            'dias'         => array_values($dias),
            'usuario'      => strtolower(param_texto($_POST, 'usuario')),
            'rol'          => param_texto($_POST, 'rol') === 'admin' ? 'admin' : 'barbero',
            'activo'       => isset($_POST['activo']) ? 1 : 0,
            'tiene_clave'  => $actual !== null && $actual['password_hash'] !== null,
        ];
        $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';

        if ($formBarbero['nombre'] === '' || longitud($formBarbero['nombre']) > 60) {
            $erroresBarbero['nombre'] = 'Ponle un nombre.';
        }
        if (longitud($formBarbero['especialidad']) > 80) {
            $erroresBarbero['especialidad'] = 'La especialidad puede tener hasta 80 caracteres.';
        }
        if (!$formBarbero['dias']) {
            $erroresBarbero['dias'] = 'Marca al menos un día.';
        }
        if ($formBarbero['usuario'] !== '') {
            if (!preg_match('/^[a-z0-9._\-]{3,40}$/', $formBarbero['usuario'])) {
                $erroresBarbero['usuario'] = 'El usuario lleva de 3 a 40 letras sin tilde, números, punto o guion.';
            } else {
                $st = $pdo->prepare('SELECT id FROM barberos WHERE usuario = ? AND id <> ?');
                $st->execute([$formBarbero['usuario'], $id]);
                if ($st->fetchColumn() !== false) {
                    $erroresBarbero['usuario'] = 'Ese usuario ya existe.';
                }
            }
        }
        if ($clave !== '' && longitud($clave) < 10) {
            $erroresBarbero['clave'] = 'La contraseña necesita al menos 10 caracteres.';
        } elseif ($clave === '' && $formBarbero['usuario'] !== '' && !$formBarbero['tiene_clave']) {
            $erroresBarbero['clave'] = 'Ponle una contraseña para que pueda entrar al panel.';
        }
        // Tiene que quedar al menos un admin activo con acceso
        $nuevoEsAdmin = $formBarbero['rol'] === 'admin' && $formBarbero['activo'] === 1 && $formBarbero['usuario'] !== '';
        if ($actual !== null && es_admin_efectivo($actual) && !$nuevoEsAdmin) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM barberos WHERE id <> ? AND rol = 'admin' AND activo = 1
                                 AND usuario IS NOT NULL AND password_hash IS NOT NULL");
            $st->execute([$id]);
            if ((int) $st->fetchColumn() === 0) {
                $erroresBarbero['rol'] = 'Tiene que quedar al menos un admin activo.';
            }
        }

        if (!$erroresBarbero) {
            $usuarioBd = $formBarbero['usuario'] === '' ? null : $formBarbero['usuario'];
            $datos = [
                $formBarbero['nombre'],
                $formBarbero['especialidad'] === '' ? null : $formBarbero['especialidad'],
                implode(',', $formBarbero['dias']),
                $usuarioBd,
                $formBarbero['rol'],
                $formBarbero['activo'],
            ];
            if ($id > 0) {
                $pdo->prepare('UPDATE barberos SET nombre = ?, especialidad = ?, dias_trabajo = ?, usuario = ?, rol = ?, activo = ? WHERE id = ?')
                    ->execute(array_merge($datos, [$id]));
            } else {
                $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM barberos')->fetchColumn();
                $pdo->prepare('INSERT INTO barberos (nombre, especialidad, dias_trabajo, usuario, rol, activo, orden, creado_en)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute(array_merge($datos, [$orden, ahora_sql()]));
                $id = (int) $pdo->lastInsertId();
            }
            if ($usuarioBd === null) {
                $pdo->prepare('UPDATE barberos SET password_hash = NULL WHERE id = ?')->execute([$id]);
            } elseif ($clave !== '') {
                $pdo->prepare('UPDATE barberos SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($clave, PASSWORD_DEFAULT), $id]);
            }
            flash('ok', 'Barbero guardado.');
            redirigir('ajustes.php#barberos');
        }
        http_response_code(422);
    }

    // ------------------------------------------------ Horario
    elseif ($accion === 'horario_guardar') {
        $entrada = is_array($_POST['horario'] ?? null) ? $_POST['horario'] : [];
        $nuevo = [];
        $horarioForm = [];
        for ($n = 1; $n <= 7; $n++) {
            $dia = is_array($entrada[$n] ?? null) ? $entrada[$n] : [];
            $abierto = !empty($dia['abierto']);
            $franjas = [];
            $crudas = [];
            foreach ((array) ($dia['f'] ?? []) as $f) {
                if (!is_array($f) || !empty($f['quitar'])) {
                    continue;
                }
                $ini = substr(param_texto($f, 'ini'), 0, 5);
                $fin = substr(param_texto($f, 'fin'), 0, 5);
                if ($ini === '' && $fin === '') {
                    continue;
                }
                $crudas[] = [$ini, $fin];
                if ($errorHorario !== null) {
                    continue;
                }
                if (!hora_valida($ini) || !hora_valida($fin)) {
                    $errorHorario = 'Revisa las horas del ' . DIAS_LARGOS[$n] . ': usa el formato 10:00.';
                } elseif ($fin <= $ini) {
                    $errorHorario = 'La hora de cierre tiene que ser posterior a la de apertura.';
                } else {
                    $franjas[] = [$ini, $fin];
                }
            }
            usort($franjas, function ($a, $b) { return strcmp($a[0], $b[0]); });
            for ($i = 1; $i < count($franjas) && $errorHorario === null; $i++) {
                if ($franjas[$i][0] < $franjas[$i - 1][1]) {
                    $errorHorario = 'Las franjas del ' . DIAS_LARGOS[$n] . ' se pisan. Revísalas.';
                }
            }
            if ($abierto && !$crudas && $errorHorario === null) {
                $errorHorario = 'Añade al menos una franja al ' . DIAS_LARGOS[$n] . ' o márcalo como cerrado.';
            }
            $nuevo[$n] = $abierto ? $franjas : [];
            $horarioForm[$n] = ['abierto' => $abierto, 'franjas' => $crudas];
        }
        if ($errorHorario === null) {
            try {
                $pdo->beginTransaction();
                $pdo->exec('DELETE FROM horario');
                $st = $pdo->prepare('INSERT INTO horario (dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?)');
                foreach ($nuevo as $n => $franjas) {
                    foreach ($franjas as [$ini, $fin]) {
                        $st->execute([$n, $ini . ':00', $fin . ':00']);
                    }
                }
                $pdo->commit();
                flash('ok', 'Horario guardado.');
                redirigir('ajustes.php#horario');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Contrapelo, horario: ' . $ex->getMessage());
                $errorHorario = 'No hemos podido guardar el horario. Inténtalo otra vez.';
            }
        }
        http_response_code(422);
    }

    // ------------------------------------------------ Días cerrados
    elseif ($accion === 'cierre_anadir') {
        $valoresCierre = ['fecha' => param_texto($_POST, 'fecha'), 'motivo' => param_texto($_POST, 'motivo')];
        if (!fecha_valida($valoresCierre['fecha']) || $valoresCierre['fecha'] < hoy()) {
            $errorCierre = 'Elige una fecha de hoy en adelante.';
        } elseif (longitud($valoresCierre['motivo']) > 80) {
            $errorCierre = 'El motivo puede tener hasta 80 caracteres.';
        } elseif (isset(dias_cerrados()[$valoresCierre['fecha']])) {
            $errorCierre = 'Ese día ya está cerrado.';
        } else {
            $st = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE estado = 'pendiente' AND inicio >= ? AND inicio < ?");
            $st->execute([$valoresCierre['fecha'] . ' 00:00:00', sumar_dias($valoresCierre['fecha'], 1) . ' 00:00:00']);
            $pendientes = (int) $st->fetchColumn();
            if ($pendientes > 0 && empty($_POST['confirmar'])) {
                $avisoCierre = $valoresCierre + ['n' => $pendientes];
            } else {
                $pdo->prepare('INSERT INTO dias_cerrados (fecha, motivo) VALUES (?, ?)')
                    ->execute([$valoresCierre['fecha'], $valoresCierre['motivo'] === '' ? null : $valoresCierre['motivo']]);
                flash('ok', 'Día cerrado añadido.');
                redirigir('ajustes.php#cierres');
            }
        }
        if ($errorCierre !== null) {
            http_response_code(422);
        }
    } elseif ($accion === 'cierre_quitar') {
        $pdo->prepare('DELETE FROM dias_cerrados WHERE id = ?')->execute([param_int($_POST, 'id', 0)]);
        flash('ok', 'Día cerrado quitado.');
        redirigir('ajustes.php#cierres');
    } else {
        redirigir('ajustes.php');
    }
}

// ================================================================ GET: formulario de barbero abierto
if ($formBarbero === null) {
    $pedido = $_GET['barbero'] ?? null;
    if ($pedido === 'nuevo') {
        $formBarbero = ['id' => 0, 'nombre' => '', 'especialidad' => '', 'dias' => [2, 3, 4, 5, 6],
            'usuario' => '', 'rol' => 'barbero', 'activo' => 1, 'tiene_clave' => false];
    } elseif (($idB = param_int($_GET, 'barbero', 0)) > 0 && ($b = barbero_por_id($idB)) !== null) {
        $formBarbero = [
            'id' => (int) $b['id'], 'nombre' => $b['nombre'], 'especialidad' => (string) $b['especialidad'],
            'dias' => array_map('intval', explode(',', (string) $b['dias_trabajo'])),
            'usuario' => (string) $b['usuario'], 'rol' => $b['rol'], 'activo' => (int) $b['activo'],
            'tiene_clave' => $b['password_hash'] !== null,
        ];
    }
}

/** Formulario de barbero (en página o en la hoja). */
function pintar_form_barbero(array $f, array $errores, string $etiquetaTitulo): void
{
    $primero = array_key_first($errores);
    $attr = function (string $campo) use ($errores, $primero): string {
        $html = isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-b-' . $campo . '"' : '';
        return $html . ($primero === $campo ? ' autofocus' : '');
    };
    $msg = function (string $campo) use ($errores): string {
        return isset($errores[$campo]) ? '<p class="campo__error" id="error-b-' . $campo . '">' . e($errores[$campo]) . '</p>' : '';
    };
    ?>
    <section class="bloque pila" id="form-barbero">
      <<?= $etiquetaTitulo ?> id="hoja-titulo" class="titulo-seccion"><?= $f['id'] ? 'Editar barbero' : 'Nuevo barbero' ?></<?= $etiquetaTitulo ?>>
      <form method="post" action="ajustes.php" class="formulario pila" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="barbero_guardar">
        <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
        <div class="campo<?= isset($errores['nombre']) ? ' campo--error' : '' ?>">
          <label for="b-nombre">Nombre</label>
          <input id="b-nombre" name="nombre" type="text" maxlength="60" required value="<?= e($f['nombre']) ?>"<?= $attr('nombre') ?>>
          <?= $msg('nombre') ?>
        </div>
        <div class="campo<?= isset($errores['especialidad']) ? ' campo--error' : '' ?>">
          <label for="b-especialidad">Especialidad (se ve en la web)</label>
          <input id="b-especialidad" name="especialidad" type="text" maxlength="80" value="<?= e($f['especialidad']) ?>"<?= $attr('especialidad') ?>>
          <?= $msg('especialidad') ?>
        </div>
        <fieldset class="campo<?= isset($errores['dias']) ? ' campo--error' : '' ?>"<?= isset($errores['dias']) ? ' aria-describedby="error-b-dias"' : '' ?>>
          <legend>Días que trabaja</legend>
          <div class="chips-casilla">
            <?php for ($d = 1; $d <= 7; $d++): ?>
              <label class="chip-casilla">
                <input type="checkbox" name="dias[]" value="<?= $d ?>"<?= in_array($d, $f['dias'], true) ? ' checked' : '' ?>>
                <span aria-hidden="true"><?= e(DIAS_INICIAL[$d]) ?></span><span class="sr"><?= e(DIAS_LARGOS[$d]) ?></span>
              </label>
            <?php endfor; ?>
          </div>
          <?= $msg('dias') ?>
        </fieldset>
        <div class="campo<?= isset($errores['usuario']) ? ' campo--error' : '' ?>">
          <label for="b-usuario">Usuario (vacío = sin acceso al panel)</label>
          <input id="b-usuario" name="usuario" type="text" maxlength="40" autocomplete="off" autocapitalize="none" spellcheck="false"
                 value="<?= e($f['usuario']) ?>"<?= $attr('usuario') ?>>
          <?= $msg('usuario') ?>
        </div>
        <div class="campo<?= isset($errores['clave']) ? ' campo--error' : '' ?>">
          <label for="b-clave">Nueva contraseña (vacía = no cambiar)</label>
          <input id="b-clave" name="clave" type="password" autocomplete="new-password" maxlength="200"<?= $attr('clave') ?>>
          <p class="campo__ayuda">Mínimo 10 caracteres.</p>
          <?= $msg('clave') ?>
        </div>
        <fieldset class="campo<?= isset($errores['rol']) ? ' campo--error' : '' ?>">
          <legend>Rol</legend>
          <label class="casilla"><input type="radio" name="rol" value="barbero"<?= $f['rol'] !== 'admin' ? ' checked' : '' ?>> Barbero</label>
          <label class="casilla"><input type="radio" name="rol" value="admin"<?= $f['rol'] === 'admin' ? ' checked' : '' ?>> Admin</label>
          <?= $msg('rol') ?>
        </fieldset>
        <label class="casilla"><input type="checkbox" name="activo" value="1"<?= $f['activo'] ? ' checked' : '' ?>> Activo (acepta citas)</label>
        <button type="submit" class="btn btn--principal" data-ocupado="Guardando…">Guardar</button>
      </form>
      <a class="btn btn--fantasma" href="ajustes.php#barberos">Volver</a>
    </section>
    <?php
}

if (es_parcial()) {
    if ($formBarbero !== null) {
        pintar_form_barbero($formBarbero, $erroresBarbero, 'h2');
    }
    exit;
}

// ================================================================ Datos para la página
$barberos = $pdo->query('SELECT id, nombre, especialidad, dias_trabajo, usuario, rol, activo FROM barberos ORDER BY orden, id')->fetchAll();
if ($horarioForm === null) {
    $horarioForm = [];
    foreach (horario_semana() as $n => $franjas) {
        $horarioForm[$n] = ['abierto' => (bool) $franjas, 'franjas' => $franjas];
    }
}
$st = $pdo->prepare('SELECT id, fecha, motivo FROM dias_cerrados WHERE fecha >= ? ORDER BY fecha');
$st->execute([hoy()]);
$cierres = $st->fetchAll();

$titulo = 'Ajustes';
$activo = 'ajustes';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<h1 class="titulo-pantalla">Ajustes</h1>
<nav class="indice" aria-label="Secciones de ajustes">
  <a href="#barberos">Barberos</a> · <a href="#horario">Horario</a> · <a href="#cierres">Cierres</a>
</nav>

<!-- ================================ Barberos -->
<section class="bloque pila" id="barberos" aria-labelledby="t-barberos">
  <div class="titulo-con-accion">
    <h2 id="t-barberos" class="titulo-seccion">Barberos</h2>
    <a class="btn btn--secundario btn--auto" href="ajustes.php?barbero=nuevo#form-barbero" data-hoja>Nuevo</a>
  </div>
  <?php if ($formBarbero !== null) { pintar_form_barbero($formBarbero, $erroresBarbero, 'h3'); } ?>
  <ul class="filas">
    <?php foreach ($barberos as $b):
        $dias = array_map(function ($d) { return mayuscula_inicial(DIAS_CORTOS[(int) $d] ?? ''); }, explode(',', (string) $b['dias_trabajo']));
    ?>
      <li class="fila fila--accion">
        <div class="fila__con-monograma">
          <?= monograma($b['nombre']) ?>
          <div>
            <p class="fila__nombre"><?= e($b['nombre']) ?><?= $b['rol'] === 'admin' ? ' · admin' : '' ?><?= (int) $b['activo'] === 0 ? ' · no activo' : '' ?></p>
            <p class="fila__meta"><?= e(implode(' ', $dias)) ?><?= $b['usuario'] === null ? ' · sin acceso al panel' : '' ?></p>
          </div>
        </div>
        <a class="btn btn--secundario btn--pequeno" href="ajustes.php?barbero=<?= (int) $b['id'] ?>#form-barbero" data-hoja>Editar<span class="sr"> <?= e($b['nombre']) ?></span></a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<!-- ================================ Horario -->
<section class="bloque pila" id="horario" aria-labelledby="t-horario">
  <h2 id="t-horario" class="titulo-seccion">Horario de apertura</h2>
  <?php if ($errorHorario !== null): ?><p class="aviso aviso--error" role="alert"><?= e($errorHorario) ?></p><?php endif; ?>
  <form method="post" action="ajustes.php#horario" class="formulario pila">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="horario_guardar">
    <?php for ($n = 1; $n <= 7; $n++): $dia = $horarioForm[$n]; $filas = $dia['franjas']; $filas[] = ['', '']; ?>
      <fieldset class="dia-horario">
        <legend class="dia-horario__nombre"><?= e(mayuscula_inicial(DIAS_LARGOS[$n])) ?></legend>
        <label class="casilla"><input type="checkbox" name="horario[<?= $n ?>][abierto]" value="1"<?= $dia['abierto'] ? ' checked' : '' ?>> Abierto</label>
        <ul class="franjas" id="franjas-<?= $n ?>">
          <?php foreach ($filas as $i => [$ini, $fin]): ?>
            <li class="franja">
              <label><span class="sr">Apertura <?= e(DIAS_LARGOS[$n]) ?></span>
                <input type="time" step="900" name="horario[<?= $n ?>][f][<?= $i ?>][ini]" value="<?= e($ini) ?>"></label>
              <span aria-hidden="true">–</span>
              <label><span class="sr">Cierre <?= e(DIAS_LARGOS[$n]) ?></span>
                <input type="time" step="900" name="horario[<?= $n ?>][f][<?= $i ?>][fin]" value="<?= e($fin) ?>"></label>
              <label class="casilla casilla--pequena"><input type="checkbox" name="horario[<?= $n ?>][f][<?= $i ?>][quitar]" value="1"> Quitar</label>
            </li>
          <?php endforeach; ?>
        </ul>
        <button type="button" class="btn btn--fantasma" data-anadir-franja aria-controls="franjas-<?= $n ?>" hidden>Añadir franja</button>
      </fieldset>
    <?php endfor; ?>
    <p class="campo__ayuda">Deja una fila vacía o marca «Quitar» para no usarla.</p>
    <button type="submit" class="btn btn--principal" data-ocupado="Guardando…">Guardar horario</button>
  </form>
</section>

<!-- ================================ Días cerrados -->
<section class="bloque pila" id="cierres" aria-labelledby="t-cierres">
  <h2 id="t-cierres" class="titulo-seccion">Días cerrados</h2>

  <?php if ($avisoCierre !== null): ?>
    <div class="aviso aviso--error pila" role="alert">
      <p>Ese día hay <?= (int) $avisoCierre['n'] ?> <?= $avisoCierre['n'] === 1 ? 'cita pendiente' : 'citas pendientes' ?>. Avisa a los clientes desde la Agenda antes de cerrarlo.</p>
      <form method="post" action="ajustes.php#cierres" class="botonera">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="cierre_anadir">
        <input type="hidden" name="fecha" value="<?= e($avisoCierre['fecha']) ?>">
        <input type="hidden" name="motivo" value="<?= e($avisoCierre['motivo']) ?>">
        <input type="hidden" name="confirmar" value="1">
        <button type="submit" class="btn btn--peligro-relleno">Cerrar igualmente</button>
        <a class="btn btn--secundario" href="ajustes.php#cierres">Volver</a>
      </form>
    </div>
  <?php endif; ?>

  <?php if ($cierres): ?>
    <ul class="filas">
      <?php foreach ($cierres as $c): ?>
        <li class="fila fila--accion">
          <p class="fila__nombre"><?= e(fecha_corta($c['fecha'], true)) ?><?= (string) $c['motivo'] !== '' ? ' · ' . e($c['motivo']) : '' ?></p>
          <form method="post" action="ajustes.php#cierres">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="cierre_quitar">
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button type="submit" class="btn btn--fantasma">Quitar<span class="sr"> el cierre del <?= e(fecha_corta($c['fecha'], true)) ?></span></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="texto-secundario">No hay días cerrados próximos.</p>
  <?php endif; ?>

  <form method="post" action="ajustes.php#cierres" class="formulario pila" novalidate>
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="cierre_anadir">
    <?php if ($errorCierre !== null): ?><p class="campo__error" id="error-cierre" role="alert"><?= e($errorCierre) ?></p><?php endif; ?>
    <div class="campo<?= $errorCierre !== null ? ' campo--error' : '' ?>">
      <label for="c-fecha">Fecha</label>
      <input id="c-fecha" name="fecha" type="date" min="<?= e(hoy()) ?>" required value="<?= e($valoresCierre['fecha']) ?>"
             <?= $errorCierre !== null ? 'aria-invalid="true" aria-describedby="error-cierre" autofocus' : '' ?>>
    </div>
    <div class="campo">
      <label for="c-motivo">Motivo (opcional)</label>
      <input id="c-motivo" name="motivo" type="text" maxlength="80" value="<?= e($valoresCierre['motivo']) ?>">
    </div>
    <button type="submit" class="btn btn--secundario">Añadir</button>
  </form>
</section>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
