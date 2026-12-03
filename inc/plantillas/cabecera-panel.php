<?php
/*
 * Cabecera del panel. Variables: $titulo, $activo ('agenda'|'caja'|...), $usuario.
 */
$poste = 'cargando';
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#16233A">
  <title><?= e($titulo) ?> · Panel <?= e(NOMBRE_CORTO) ?></title>
  <link rel="stylesheet" href="<?= e(RAIZ) ?>assets/css/estilos.css">
  <link rel="icon" href="<?= e(RAIZ) ?>assets/img/favicon.svg" type="image/svg+xml">
  <script src="<?= e(RAIZ) ?>assets/js/app.js" defer></script>
</head>
<body class="panel">
<?php include __DIR__ . '/iconos.svg.php'; ?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<?php include __DIR__ . '/nav-panel.php'; ?>
<div class="panel__area">
  <header class="cabecera cabecera--panel sobre-tinta">
    <div class="contenedor cabecera__fila">
      <span class="cabecera__titulo"><?= e($titulo) ?></span>
      <span class="cabecera__usuario">
        <span><?= e($usuario['nombre']) ?></span>
        <form method="post" action="logout.php" class="solo-movil">
          <?= csrf_campo() ?>
          <button type="submit" class="cabecera__enlace">Salir</button>
        </form>
      </span>
    </div>
  </header>
  <?php include __DIR__ . '/poste.php'; ?>
  <main id="contenido" class="contenedor panel__main" tabindex="-1">
