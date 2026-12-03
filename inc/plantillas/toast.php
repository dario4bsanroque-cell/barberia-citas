<?php
/*
 * Toasts a partir de los mensajes flash. Funcionan sin JS (se ven en la página);
 * con JS se cierran solos: éxito 5 s, con «Deshacer» 8 s, errores hasta cerrarlos.
 */
$mensajes = flash_sacar();
$okes = array_filter($mensajes, function ($m) { return ($m['tipo'] ?? '') !== 'error'; });
$errores = array_filter($mensajes, function ($m) { return ($m['tipo'] ?? '') === 'error'; });
?>
<div class="toasts">
  <div class="toasts__pila" role="alert">
    <?php foreach ($errores as $m): ?>
      <div class="toast toast--error" data-duracion="0">
        <p class="toast__texto"><?= e($m['texto']) ?></p>
        <button type="button" class="toast__boton toast__cerrar" hidden>Cerrar</button>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="toasts__pila" role="status" aria-live="polite">
    <?php foreach ($okes as $m): $deshacer = $m['deshacer'] ?? null; ?>
      <div class="toast toast--ok" data-duracion="<?= $deshacer ? 8000 : 5000 ?>">
        <p class="toast__texto"><?= e($m['texto']) ?></p>
        <?php if ($deshacer): ?>
          <form method="post" action="cita-estado.php">
            <?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= (int) $deshacer['id'] ?>">
            <input type="hidden" name="estado" value="pendiente">
            <input type="hidden" name="volver" value="<?= e($deshacer['volver']) ?>">
            <button type="submit" class="toast__boton">Deshacer</button>
          </form>
        <?php endif; ?>
        <button type="button" class="toast__boton toast__cerrar" hidden>Cerrar</button>
      </div>
    <?php endforeach; ?>
  </div>
</div>
