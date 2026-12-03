<?php /* Pie de las páginas públicas. */ ?>
</main>
<footer class="pie">
  <div class="contenedor pie__fila">
    <p><?= e(DIRECCION) ?></p>
    <p>
      <a href="<?= e(wa_link(WHATSAPP_BARBERIA, 'Hola, ' . NOMBRE_CORTO . '. ')) ?>" target="_blank" rel="noopener">
        Escríbenos por WhatsApp<span class="sr"> (se abre WhatsApp)</span></a>
    </p>
    <p class="pie__nota">Negocio ficticio de ejemplo. Los datos y el teléfono son inventados.</p>
  </div>
</footer>
<?php include __DIR__ . '/toast.php'; ?>
</body>
</html>
