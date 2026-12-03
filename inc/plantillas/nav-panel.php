<?php
/*
 * Navegación del panel: barra inferior en móvil, lateral desde 900 px.
 * Un barbero sin rol admin solo ve Agenda, Caja y Clientes.
 */
$destinos = [
    'agenda'   => ['agenda.php', 'Agenda', 'agenda'],
    'caja'     => ['caja.php', 'Caja', 'caja'],
    'clientes' => ['clientes.php', 'Clientes', 'clientes'],
];
if ($usuario['rol'] === 'admin') {
    $destinos['servicios'] = ['servicios.php', 'Servicios', 'servicios'];
    $destinos['ajustes'] = ['ajustes.php', 'Ajustes', 'ajustes'];
}
?>
<nav class="panel-nav sobre-tinta" aria-label="Panel">
  <a class="panel-nav__marca marca" href="agenda.php"><?= e(NOMBRE_CORTO) ?></a>
  <ul class="panel-nav__lista panel-nav__lista--<?= count($destinos) ?>">
    <?php foreach ($destinos as $clave => [$url, $texto, $icono]): ?>
      <li>
        <a href="<?= e($url) ?>"<?= $clave === $activo ? ' aria-current="page"' : '' ?>>
          <?= icono($icono) ?><span><?= e($texto) ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" action="logout.php" class="panel-nav__salir">
    <?= csrf_campo() ?>
    <button type="submit"><?= icono('salir') ?><span>Salir</span></button>
  </form>
</nav>
