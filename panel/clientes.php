<?php
/*
 * Lista de clientes con buscador (nombre o móvil) y «Ver más» de 30 en 30.
 * Con JS el buscador filtra al escribir (?parcial=1 devuelve solo los resultados).
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_login();
$pdo = db();

const POR_PAGINA = 30;

$q = param_texto($_GET, 'q');
if (longitud($q) > 60) {
    $q = '';
}
$limite = param_int($_GET, 'n', POR_PAGINA);
$limite = max(POR_PAGINA, min(600, $limite - $limite % POR_PAGINA));

// Filtro: nombre LIKE o teléfono LIKE (con el texto reducido a dígitos)
$donde = '';
$datos = [];
if ($q !== '') {
    $donde = ' WHERE cl.nombre LIKE :nombre';
    $datos[':nombre'] = '%' . addcslashes($q, '%_\\') . '%';
    $digitos = preg_replace('/\D/', '', $q);
    if ($digitos !== '') {
        $donde .= ' OR cl.telefono LIKE :telefono';
        $datos[':telefono'] = '%' . $digitos . '%';
    }
}

$st = $pdo->prepare('SELECT COUNT(*) FROM clientes cl' . $donde);
$st->execute($datos);
$cuantos = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT cl.id, cl.nombre, cl.telefono,
                            (SELECT COUNT(*) FROM citas c WHERE c.cliente_id = cl.id AND c.estado = 'hecha') AS visitas,
                            (SELECT MAX(c.inicio) FROM citas c WHERE c.cliente_id = cl.id AND c.estado = 'hecha') AS ultima
                     FROM clientes cl" . $donde . ' ORDER BY cl.nombre, cl.id LIMIT :limite');
foreach ($datos as $clave => $valor) {
    $st->bindValue($clave, $valor);
}
$st->bindValue(':limite', $limite, PDO::PARAM_INT);
$st->execute();
$clientes = $st->fetchAll();

/** Bloque de resultados (se reutiliza en la respuesta parcial). */
function pintar_resultados(string $q, int $cuantos, array $clientes, int $limite): void
{
    if ($q === '') {
        $contador = $cuantos . ($cuantos === 1 ? ' cliente' : ' clientes');
    } else {
        $contador = $cuantos . ($cuantos === 1 ? ' resultado' : ' resultados');
    }
    if ($cuantos === 0) {
        echo $q === ''
            ? vacio('Aún no hay clientes. Aparecerán solos con la primera reserva.')
            : vacio('Nadie coincide con «' . $q . '». Prueba con el móvil.');
        return;
    }
    ?>
    <p class="texto-secundario" role="status"><?= e($contador) ?></p>
    <ul class="filas">
      <?php foreach ($clientes as $cl): ?>
        <li>
          <a class="fila" href="cliente.php?id=<?= (int) $cl['id'] ?>">
            <span class="fila__nombre"><?= e($cl['nombre']) ?></span>
            <span class="fila__meta">
              <?= e(tel_mostrar($cl['telefono'])) ?> · <?= (int) $cl['visitas'] ?> <?= (int) $cl['visitas'] === 1 ? 'visita' : 'visitas' ?><?php if ($cl['ultima']): ?> · Última: <?= e(fecha_corta($cl['ultima'])) ?><?php endif; ?>
            </span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($cuantos > $limite): ?>
      <a class="btn btn--secundario" href="clientes.php?<?= e(http_build_query(['q' => $q, 'n' => $limite + POR_PAGINA])) ?>">Ver más</a>
    <?php endif;
}

if (es_parcial()) {
    pintar_resultados($q, $cuantos, $clientes, $limite);
    exit;
}

$titulo = 'Clientes';
$activo = 'clientes';
include __DIR__ . '/../inc/plantillas/cabecera-panel.php';
?>
<h1 class="sr">Clientes</h1>
<form method="get" action="clientes.php" class="buscador" role="search">
  <label for="q">Buscar por nombre o móvil</label>
  <div class="campo__con-boton">
    <input id="q" name="q" type="search" value="<?= e($q) ?>" maxlength="60" autocomplete="off" data-buscar>
    <button type="submit" class="btn btn--secundario btn--auto" data-sin-js>Buscar</button>
  </div>
</form>
<div id="resultados" class="resultados">
  <?php pintar_resultados($q, $cuantos, $clientes, $limite); ?>
</div>
<?php include __DIR__ . '/../inc/plantillas/pie-panel.php'; ?>
