<?php
/*
 * Ficha de cliente: datos, cifras, notas (POST normal) e historial de citas.
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_login();
$pdo = db();

$id = param_int($_GET, 'id', 0);
$st = $pdo->prepare('SELECT id, nombre, telefono, notas FROM clientes WHERE id = ?');
$st->execute([$id]);
$cliente = $st->fetch();
if (!$cliente) {
    flash('error', 'No encontramos ese cliente.');
    redirigir('clientes.php');
}
$urlFicha = 'cliente.php?id=' . (int) $cliente['id'];

// ---------------------------------------------------------------- Guardar notas
$errorNotas = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_o_volver($urlFicha);
    $notas = is_string($_POST['notas'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['notas'])) : '';
    $notas = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $notas);
    if (longitud($notas) > 2000) {
        $errorNotas = 'Las notas pueden tener hasta 2000 caracteres.';
        $cliente['notas'] = $notas;
        http_response_code(422);
    } else {
        $pdo->prepare('UPDATE clientes SET notas = ? WHERE id = ?')->execute([$notas === '' ? null : $notas, $cliente['id']]);
        flash('ok', 'Notas guardadas.');
        redirigir($urlFicha);
    }
}

// ---------------------------------------------------------------- Cifras e historial
$st = $pdo->prepare("SELECT
        SUM(estado = 'hecha') AS visitas,
        COALESCE(SUM(CASE WHEN estado = 'hecha' THEN precio_cent ELSE 0 END), 0) AS gastado,
        SUM(estado = 'no_presentado') AS no_vino
    FROM citas WHERE cliente_id = ?");
$st->execute([$cliente['id']]);
$cifras = $st->fetch();

$st = $pdo->prepare('SELECT c.inicio, c.estado, c.cancelada_por, c.precio_cent, s.nombre AS servicio, b.nombre AS barbero
                     FROM citas c JOIN servicios s ON s.id = c.servicio_id JOIN barberos b ON b.id = c.barbero_id
                     WHERE c.cliente_id = ? ORDER BY c.inicio DESC LIMIT 100');
$st->execute([$cliente['id']]);
$historial = $st->fetchAll();

$titulo = $cliente['nombre'];
$activo = 'clientes';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<p><a class="btn btn--fantasma" href="clientes.php">Atrás</a></p>
<div class="pila">
  <h1 class="titulo-pantalla"><?= e($cliente['nombre']) ?></h1>
  <p><a class="enlace-grande" href="tel:+<?= e($cliente['telefono']) ?>"><?= icono('tel') ?> <?= e(tel_mostrar($cliente['telefono'])) ?></a></p>
  <a class="btn btn--wa btn--auto" target="_blank" rel="noopener"
     href="<?= e(wa_link($cliente['telefono'], 'Hola, ' . primer_nombre($cliente['nombre']) . '. ')) ?>">
    <?= icono('wa') ?>Escribir por WhatsApp<span class="sr"> (se abre WhatsApp)</span></a>

  <dl class="cifras">
    <div class="cifra"><dt class="cifra__txt">visitas</dt><dd class="cifra__num"><?= (int) $cifras['visitas'] ?></dd></div>
    <div class="cifra"><dt class="cifra__txt">gastado</dt><dd class="cifra__num"><?= e(dinero($cifras['gastado'])) ?></dd></div>
    <div class="cifra"><dt class="cifra__txt">no vino</dt><dd class="cifra__num"><?= (int) $cifras['no_vino'] ?></dd></div>
  </dl>

  <section class="bloque">
    <h2 class="titulo-seccion">Notas</h2>
    <form method="post" action="<?= e($urlFicha) ?>" class="formulario pila">
      <?= csrf_campo() ?>
      <div class="campo<?= $errorNotas ? ' campo--error' : '' ?>">
        <label for="notas" class="sr">Notas</label>
        <textarea id="notas" name="notas" rows="4" maxlength="2000" aria-describedby="ayuda-notas<?= $errorNotas ? ' error-notas' : '' ?>"
          <?= $errorNotas ? 'aria-invalid="true" autofocus' : '' ?>><?= e($cliente['notas']) ?></textarea>
        <p class="campo__ayuda" id="ayuda-notas">Lo que conviene recordar: tipo de corte, número de máquina, alergias…</p>
        <?php if ($errorNotas): ?><p class="campo__error" id="error-notas"><?= e($errorNotas) ?></p><?php endif; ?>
      </div>
      <button type="submit" class="btn btn--principal btn--auto" data-ocupado="Guardando…">Guardar notas</button>
    </form>
  </section>

  <section class="bloque">
    <h2 class="titulo-seccion">Historial</h2>
    <?php if (!$historial): ?>
      <p>Todavía no tiene citas.</p>
    <?php else: ?>
      <ul class="historial">
        <?php foreach ($historial as $h): ?>
          <li>
            <p><?= e(fecha_corta($h['inicio'], true)) ?> · <?= e($h['servicio']) ?> · <?= e($h['barbero']) ?></p>
            <p class="texto-secundario"><?= e(dinero($h['precio_cent'])) ?> · <?= chip_estado($h['estado'], $h['cancelada_por']) ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
