/*
 * Barbería Contrapelo · mejora progresiva (sin dependencias).
 * Todo funciona sin este archivo; aquí solo se mejora:
 * doble envío bloqueado, toasts que se cierran, ver contraseña, huecos con fetch,
 * hoja inferior con <dialog>, buscador al escribir y «Añadir franja».
 */
(function () {
  'use strict';
  var doc = document;
  doc.documentElement.classList.add('js');

  function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }

  /* ---------- 1. Doble envío bloqueado y botón «Guardando…» ---------- */
  doc.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (form.dataset.enviando === '1') { ev.preventDefault(); return; }
    form.dataset.enviando = '1';
    var boton = ev.submitter || $('[type=submit]', form);
    if (boton) {
      boton.setAttribute('aria-busy', 'true');
      if (boton.dataset.ocupado) {
        boton.dataset.texto = boton.textContent;
        boton.textContent = boton.dataset.ocupado;
      }
      // Se deshabilita después de que el navegador recoja los datos (incluido el botón pulsado)
      setTimeout(function () { boton.disabled = true; }, 0);
    }
    var poste = $('#poste-carga');
    if (poste) { poste.hidden = false; }
  });

  // Al volver con «Atrás» (caché del navegador) se reactivan los formularios
  window.addEventListener('pageshow', function (ev) {
    if (!ev.persisted) { return; }
    $$('form[data-enviando]').forEach(function (f) { delete f.dataset.enviando; });
    $$('[aria-busy="true"]').forEach(function (b) {
      b.removeAttribute('aria-busy');
      b.disabled = false;
      if (b.dataset.texto) { b.textContent = b.dataset.texto; }
    });
    var poste = $('#poste-carga');
    if (poste) { poste.hidden = true; }
  });

  /* ---------- 2. Toasts ---------- */
  $$('.toast').forEach(function (toast) {
    var cerrar = $('.toast__cerrar', toast);
    if (cerrar) {
      cerrar.hidden = false;
      cerrar.addEventListener('click', function () { toast.remove(); });
    }
    var ms = parseInt(toast.dataset.duracion || '0', 10);
    if (ms > 0) { setTimeout(function () { toast.remove(); }, ms); }
  });

  /* ---------- 3. Ver / ocultar contraseña ---------- */
  $$('[data-ver-clave]').forEach(function (boton) {
    var campo = doc.getElementById(boton.getAttribute('aria-controls'));
    if (!campo) { return; }
    boton.hidden = false;
    boton.addEventListener('click', function () {
      var ver = campo.type === 'password';
      campo.type = ver ? 'text' : 'password';
      boton.textContent = ver ? 'Ocultar' : 'Ver';
      boton.setAttribute('aria-pressed', ver ? 'true' : 'false');
    });
  });

  /* ---------- 4. Foco en el primer campo con error ---------- */
  var conError = $('[aria-invalid="true"]');
  if (conError && doc.activeElement !== conError) { conError.focus(); }

  /* ---------- 5. Huecos del paso 3 con fetch ---------- */
  var zona = $('#zona-huecos');
  if (zona && window.fetch) {
    var rejilla = $('#huecos');
    var posteHuecos = $('#poste-huecos');

    var crear = function (etiqueta, clase, texto) {
      var el = doc.createElement(etiqueta);
      if (clase) { el.className = clase; }
      if (texto) { el.textContent = texto; }
      return el;
    };

    var pintar = function (datos) {
      rejilla.textContent = '';
      if (datos.estado === 'libre') {
        [['manana', 'Mañana'], ['tarde', 'Tarde']].forEach(function (g) {
          if (!datos[g[0]].length) { return; }
          rejilla.appendChild(crear('h3', 'subtitulo', g[1]));
          var lista = crear('ul', 'chips');
          datos[g[0]].forEach(function (hora) {
            var li = crear('li');
            var a = crear('a', 'chip', hora);
            a.href = zona.dataset.paso4 + '&fecha=' + encodeURIComponent(datos.fecha) + '&hora=' + encodeURIComponent(hora);
            li.appendChild(a);
            lista.appendChild(li);
          });
          rejilla.appendChild(lista);
        });
      } else {
        var aviso = crear('div', 'aviso');
        aviso.appendChild(crear('p', '', datos.mensaje));
        if (datos.boton && datos.siguiente) {
          var b = crear('a', 'btn btn--secundario btn--auto', datos.boton);
          b.href = zona.dataset.paso3 + '&fecha=' + encodeURIComponent(datos.siguiente);
          b.dataset.fecha = datos.siguiente;
          aviso.appendChild(b);
        }
        rejilla.appendChild(aviso);
      }
      var mes = $('#mes');
      if (mes) { mes.textContent = datos.mes; }
    };

    var cargarDia = function (fecha, href) {
      $$('.dias .dia').forEach(function (d) {
        var activo = d.dataset.fecha === fecha;
        d.classList.toggle('dia--activo', activo);
        if (activo) { d.setAttribute('aria-current', 'date'); } else { d.removeAttribute('aria-current'); }
      });
      // Chips fantasma mientras llega la respuesta
      rejilla.setAttribute('aria-busy', 'true');
      rejilla.textContent = '';
      rejilla.appendChild(crear('p', 'sr', 'Buscando horas libres…'));
      var fantasmas = crear('ul', 'chips');
      for (var i = 0; i < 8; i++) { fantasmas.appendChild(crear('li', 'chip chip--fantasma')); }
      rejilla.appendChild(fantasmas);
      if (posteHuecos) { posteHuecos.hidden = false; }

      fetch(zona.dataset.api + '&fecha=' + encodeURIComponent(fecha), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); })
        .then(function (datos) {
          pintar(datos);
          if (window.history && history.replaceState) { history.replaceState(null, '', href); }
        })
        .catch(function () { window.location.href = href; })
        .then(function () {
          rejilla.removeAttribute('aria-busy');
          if (posteHuecos) { posteHuecos.hidden = true; }
        });
    };

    doc.addEventListener('click', function (ev) {
      var a = ev.target.closest('a[data-fecha]');
      if (!a || ev.ctrlKey || ev.metaKey || ev.shiftKey) { return; }
      ev.preventDefault();
      var dia = $('.dias a.dia[data-fecha="' + a.dataset.fecha + '"]');
      if (dia && a !== dia) { dia.scrollIntoView({ block: 'nearest', inline: 'center' }); }
      cargarDia(a.dataset.fecha, a.href);
    });
  }

  /* Cerrar los menús «⋯» (<details>) al pulsar fuera */
  doc.addEventListener('click', function (ev) {
    Array.prototype.forEach.call(doc.querySelectorAll('details.mas[open]'), function (d) {
      if (!d.contains(ev.target)) { d.removeAttribute('open'); }
    });
  });

  /* Al cargar, centrar en la tira el día elegido (sin mover la página) */
  var tiraDias = $('.dias');
  var diaActivo = tiraDias && $('.dias .dia--activo');
  if (diaActivo) {
    tiraDias.scrollLeft = diaActivo.offsetLeft - (tiraDias.clientWidth - diaActivo.offsetWidth) / 2;
  }

  /* ---------- 6. Hoja inferior (<dialog>) en el panel ---------- */
  var hoja = $('#hoja');
  if (hoja && typeof hoja.showModal === 'function' && window.fetch && window.URL) {
    var contenido = $('#hoja-contenido');
    var origen = null;

    doc.addEventListener('click', function (ev) {
      var a = ev.target.closest('a[data-hoja]');
      if (!a || ev.ctrlKey || ev.metaKey || ev.shiftKey) { return; }
      ev.preventDefault();
      origen = a;
      var url = new URL(a.href, window.location.href);
      url.searchParams.set('parcial', '1');
      url.hash = '';
      var poste = $('#poste-carga');
      if (poste) { poste.hidden = false; }
      fetch(url.toString(), { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.text(); })
        .then(function (html) {
          if (!html.trim()) { throw new Error('vacío'); }
          contenido.innerHTML = html; // HTML del propio servidor, ya escapado allí
          hoja.showModal();
          var primero = $('input:not([type=hidden]), select, textarea', contenido);
          if (primero) { primero.focus(); }
        })
        .catch(function () { window.location.href = a.href; })
        .then(function () { if (poste) { poste.hidden = true; } });
    });

    $('[data-cerrar]', hoja).addEventListener('click', function () { hoja.close(); });
    hoja.addEventListener('click', function (ev) { if (ev.target === hoja) { hoja.close(); } });
    hoja.addEventListener('close', function () {
      contenido.textContent = '';
      if (origen) { origen.focus(); }
    });
  }

  /* ---------- 7. Buscador de clientes al escribir (250 ms) ---------- */
  var buscador = $('[data-buscar]');
  var resultados = $('#resultados');
  if (buscador && resultados && window.fetch && window.URL) {
    var espera = null;
    var buscar = function () {
      var url = new URL(buscador.form.getAttribute('action'), window.location.href);
      url.searchParams.set('q', buscador.value);
      var visible = url.toString();
      url.searchParams.set('parcial', '1');
      fetch(url.toString(), { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.text(); })
        .then(function (html) {
          resultados.innerHTML = html;
          if (history.replaceState) { history.replaceState(null, '', visible); }
        })
        .catch(function () { /* sin red: queda el botón Buscar del formulario */ });
    };
    buscador.addEventListener('input', function () {
      clearTimeout(espera);
      espera = setTimeout(buscar, 250);
    });
  }

  /* ---------- 8. «Añadir franja» en el horario ---------- */
  var contador = 100;
  $$('[data-anadir-franja]').forEach(function (boton) {
    boton.hidden = false;
    boton.addEventListener('click', function () {
      var lista = doc.getElementById(boton.getAttribute('aria-controls'));
      var modelo = lista && lista.lastElementChild;
      if (!modelo) { return; }
      var nueva = modelo.cloneNode(true);
      contador++;
      $$('input', nueva).forEach(function (campo) {
        campo.name = campo.name.replace(/\[f\]\[\d+\]/, '[f][' + contador + ']');
        if (campo.type === 'checkbox') { campo.checked = false; } else { campo.value = ''; }
      });
      lista.appendChild(nueva);
      $('input', nueva).focus();
    });
  });
})();
