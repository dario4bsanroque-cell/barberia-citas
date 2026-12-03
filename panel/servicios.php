<?php
/*
 * Servicios (solo admin): lista, crear/editar, activar y desactivar. No se borra nada.
 * ?editar=ID o ?nuevo=1 muestran el formulario (con JS se abre en la hoja con ?parcial=1).
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_admin();
$pdo = db();

$errores = [];
$form = null; // datos del formulario abierto (si lo hay)

/** Servicio por id o null. */
function servicio_por_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM servicios WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

// ---------------------------------------------------------------- POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_o_volver('servicios.php');
    $accion = param_texto($_POST, 'accion');
    $id = param_int($_POST, 'id', 0);

    if ($accion === 'guardar') {
        $form = [
            'id'          => $id,
            'nombre'      => preg_replace('/\s+/u', ' ', param_texto($_POST, 'nombre')),
            'duracion'    => param_int($_POST, 'duracion', 0),
            'precio'      => param_texto($_POST, 'precio'),
            'descripcion' => param_texto($_POST, 'descripcion'),
            'activo'      => isset($_POST['activo']) ? 1 : 0,
        ];
        if ($form['nombre'] === '' || longitud($form['nombre']) > 80) {
            $errores['nombre'] = 'Ponle un nombre.';
        }
        if ($form['duracion'] < 10 || $form['duracion'] > 120 || $form['duracion'] % 5 !== 0) {
            $errores['duracion'] = 'La duración va de 10 a 120 minutos.';
        }
        $cent = precio_a_cent($form['precio']);
        if ($cent === null) {
            $errores['precio'] = 'Escribe un precio, por ejemplo 14,50.';
        }
        if (longitud($form['descripcion']) > 160) {
            $errores['descripcion'] = 'La descripción puede tener hasta 160 caracteres.';
        }
        if ($id > 0 && servicio_por_id($id) === null) {
            redirigir('servicios.php');
        }
        if (!$errores) {
            $descripcion = $form['descripcion'] === '' ? null : $form['descripcion'];
            if ($id > 0) {
                $pdo->prepare('UPDATE servicios SET nombre = ?, duracion_min = ?, precio_cent = ?, descripcion = ?, activo = ? WHERE id = ?')
                    ->execute([$form['nombre'], $form['duracion'], $cent, $descripcion, $form['activo'], $id]);
            } else {
                $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM servicios')->fetchColumn();
                $pdo->prepare('INSERT INTO servicios (nombre, descripcion, duracion_min, precio_cent, activo, orden, creado_en)
                               VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$form['nombre'], $descripcion, $form['duracion'], $cent, $form['activo'], $orden, ahora_sql()]);
            }
            flash('ok', 'Servicio guardado.');
            redirigir('servicios.php');
        }
        http_response_code(422);
    } elseif ($accion === 'desactivar' || $accion === 'activar') {
        $servicio = servicio_por_id($id);
        if ($servicio === null) {
            redirigir('servicios.php');
        }
        $activar = $accion === 'activar';
        $pdo->prepare('UPDATE servicios SET activo = ? WHERE id = ?')->execute([$activar ? 1 : 0, $id]);
        if ($activar) {
            flash('ok', '«' . $servicio['nombre'] . '» vuelve a estar visible.');
        } else {
            $st = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE servicio_id = ? AND estado = 'pendiente' AND inicio >= ?");
            $st->execute([$id, ahora_sql()]);
            $pendientes = (int) $st->fetchColumn();
            $texto = '«' . $servicio['nombre'] . '» ya no se ve en la web.';
            if ($pendientes > 0) {
                $texto .= ' Tiene ' . $pendientes . ($pendientes === 1 ? ' cita pendiente' : ' citas pendientes')
                    . '. Se mantienen; solo deja de ofrecerse.';
            }
            flash('ok', $texto);
        }
        redirigir('servicios.php');
    } else {
        redirigir('servicios.php');
    }
}

// ---------------------------------------------------------------- GET: formulario abierto
if ($form === null) {
    if (isset($_GET['nuevo'])) {
        $form = ['id' => 0, 'nombre' => '', 'duracion' => 30, 'precio' => '', 'descripcion' => '', 'activo' => 1];
    } elseif (($editar = param_int($_GET, 'editar', 0)) > 0 && ($s = servicio_por_id($editar)) !== null) {
        $form = [
            'id' => (int) $s['id'], 'nombre' => $s['nombre'], 'duracion' => (int) $s['duracion_min'],
            'precio' => cent_a_campo((int) $s['precio_cent']), 'descripcion' => (string) $s['descripcion'],
            'activo' => (int) $s['activo'],
        ];
    }
}

/** Formulario de servicio (en página o dentro de la hoja). */
function pintar_form_servicio(array $form, array $errores, string $etiquetaTitulo): void
{
    $err = function (string $campo) use ($errores): string {
        return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . $campo . '"' : '';
    };
    $primero = array_key_first($errores);
    $foco = function (string $campo) use ($primero): string {
        return $primero === $campo ? ' autofocus' : '';
    };
    $msg = function (string $campo) use ($errores): string {
        return isset($errores[$campo]) ? '<p class="campo__error" id="error-' . $campo . '">' . e($errores[$campo]) . '</p>' : '';
    };
    ?>
    <section class="bloque pila" id="formulario">
      <<?= $etiquetaTitulo ?> id="hoja-titulo" class="titulo-seccion"><?= $form['id'] ? 'Editar servicio' : 'Nuevo servicio' ?></<?= $etiquetaTitulo ?>>
      <form method="post" action="servicios.php" class="formulario pila" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <div class="campo<?= isset($errores['nombre']) ? ' campo--error' : '' ?>">
          <label for="s-nombre">Nombre</label>
          <input id="s-nombre" name="nombre" type="text" maxlength="80" required value="<?= e($form['nombre']) ?>"<?= $err('nombre') . $foco('nombre') ?>>
          <?= $msg('nombre') ?>
        </div>
        <div class="campo<?= isset($errores['duracion']) ? ' campo--error' : '' ?>">
          <label for="s-duracion">Duración (min)</label>
          <select id="s-duracion" name="duracion"<?= $err('duracion') . $foco('duracion') ?>>
            <?php for ($m = 10; $m <= 120; $m += 5): ?>
              <option value="<?= $m ?>"<?= (int) $form['duracion'] === $m ? ' selected' : '' ?>><?= $m ?> min</option>
            <?php endfor; ?>
          </select>
          <?= $msg('duracion') ?>
        </div>
        <div class="campo<?= isset($errores['precio']) ? ' campo--error' : '' ?>">
          <label for="s-precio">Precio (€)</label>
          <input id="s-precio" name="precio" type="text" inputmode="decimal" maxlength="8" required value="<?= e($form['precio']) ?>"<?= $err('precio') . $foco('precio') ?>>
          <?= $msg('precio') ?>
        </div>
        <div class="campo<?= isset($errores['descripcion']) ? ' campo--error' : '' ?>">
          <label for="s-descripcion">Descripción (opcional)</label>
          <input id="s-descripcion" name="descripcion" type="text" maxlength="160" value="<?= e($form['descripcion']) ?>"<?= $err('descripcion') . $foco('descripcion') ?>>
          <?= $msg('descripcion') ?>
        </div>
        <label class="casilla"><input type="checkbox" name="activo" value="1"<?= $form['activo'] ? ' checked' : '' ?>> Visible en la web</label>
        <button type="submit" class="btn btn--principal" data-ocupado="Guardando…">Guardar</button>
      </form>
      <?php if ($form['id'] && $form['activo']): ?>
        <form method="post" action="servicios.php">
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="desactivar">
          <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
          <button type="submit" class="btn btn--peligro">Desactivar servicio</button>
        </form>
      <?php endif; ?>
      <a class="btn btn--fantasma" href="servicios.php">Volver a la lista</a>
    </section>
    <?php
}

if (es_parcial()) {
    if ($form !== null) {
        pintar_form_servicio($form, $errores, 'h2');
    }
    exit;
}

$servicios = $pdo->query('SELECT * FROM servicios ORDER BY orden, id')->fetchAll();
$activos = array_filter($servicios, function ($s) { return (int) $s['activo'] === 1; });
$inactivos = array_filter($servicios, function ($s) { return (int) $s['activo'] === 0; });

$titulo = 'Servicios';
$activo = 'servicios';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<div class="titulo-con-accion">
  <h1 class="titulo-pantalla">Servicios</h1>
  <a class="btn btn--secundario btn--auto" href="servicios.php?nuevo=1#formulario" data-hoja>Nuevo</a>
</div>

<?php if ($form !== null) { pintar_form_servicio($form, $errores, 'h2'); } ?>

<?php if (!$servicios): ?>
  <?= vacio('Aún no hay servicios. Crea el primero para abrir las reservas.', 'servicios.php?nuevo=1#formulario', 'Crear servicio') ?>
<?php else: ?>
  <ul class="filas">
    <?php foreach ($activos as $s): ?>
      <li class="fila fila--accion">
        <div>
          <p class="fila__nombre"><?= e($s['nombre']) ?></p>
          <p class="fila__meta"><?= (int) $s['duracion_min'] ?> min · <?= e(dinero($s['precio_cent'])) ?></p>
        </div>
        <a class="btn btn--secundario btn--pequeno" href="servicios.php?editar=<?= (int) $s['id'] ?>#formulario" data-hoja>Editar<span class="sr"> <?= e($s['nombre']) ?></span></a>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($inactivos): ?>
    <details class="plegable">
      <summary>Desactivados (<?= count($inactivos) ?>)</summary>
      <ul class="filas">
        <?php foreach ($inactivos as $s): ?>
          <li class="fila fila--accion">
            <div>
              <p class="fila__nombre"><?= e($s['nombre']) ?></p>
              <p class="fila__meta"><?= (int) $s['duracion_min'] ?> min · <?= e(dinero($s['precio_cent'])) ?></p>
            </div>
            <form method="post" action="servicios.php">
              <?= csrf_campo() ?>
              <input type="hidden" name="accion" value="activar">
              <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
              <button type="submit" class="btn btn--secundario btn--pequeno">Activar<span class="sr"> <?= e($s['nombre']) ?></span></button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </details>
  <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
