<?php
/*
 * Cabecera de las páginas públicas.
 * Variables: $titulo (title), $atras (url|null), $poste (ver poste.php|null),
 *            $enlaceCabecera ([url, texto]|null), $sinIndexar (bool)
 */
$atras = $atras ?? null;
$poste = $poste ?? null;
$enlaceCabecera = $enlaceCabecera ?? null;
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?></title>
  <meta name="description" content="Reserva tu cita en <?= e(NOMBRE_NEGOCIO) ?>, <?= e(DIRECCION) ?>. Corte, barba y afeitado a navaja.">
  <?php if (!empty($sinIndexar)): ?><meta name="robots" content="noindex"><?php endif; ?>
  <meta name="theme-color" content="#16233A">
  <link rel="stylesheet" href="<?= e(RAIZ) ?>assets/css/estilos.css">
  <link rel="icon" href="<?= e(RAIZ) ?>assets/img/favicon.svg" type="image/svg+xml">
  <script src="<?= e(RAIZ) ?>assets/js/app.js" defer></script>
</head>
<body>
<?php include __DIR__ . '/iconos.svg.php'; ?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="cabecera sobre-tinta">
  <div class="contenedor cabecera__fila">
    <?php if ($atras !== null): ?>
      <a class="cabecera__enlace" href="<?= e($atras) ?>">Atrás</a>
      <a class="marca" href="<?= e(RAIZ) ?>index.php"><?= e(NOMBRE_CORTO) ?></a>
    <?php else: ?>
      <a class="marca" href="<?= e(RAIZ) ?>index.php"><?= e(NOMBRE_CORTO) ?></a>
      <?php if ($enlaceCabecera !== null): ?>
        <a class="cabecera__enlace" href="<?= e($enlaceCabecera[0]) ?>"><?= e($enlaceCabecera[1]) ?></a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</header>
<?php include __DIR__ . '/poste.php'; ?>
<main id="contenido" tabindex="-1">
