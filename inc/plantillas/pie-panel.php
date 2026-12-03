<?php /* Pie del panel: toasts y la hoja inferior (<dialog>) que usa app.js. */ ?>
  </main>
</div>
<?php include __DIR__ . '/toast.php'; ?>
<dialog class="hoja" id="hoja" aria-labelledby="hoja-titulo">
  <div class="hoja__barra">
    <button type="button" class="btn btn--fantasma" data-cerrar>Cerrar</button>
  </div>
  <div id="hoja-contenido"></div>
</dialog>
</body>
</html>
