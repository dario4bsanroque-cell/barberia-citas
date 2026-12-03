# Barbería Contrapelo · Plan de diseño de la microapp de citas

> Negocio **ficticio**. Nombre, personas, teléfonos y dirección de este documento son inventados.
> Stack: PHP 8 + MySQL (XAMPP, PDO), sin frameworks. Solo en español. Mobile-first desde 360 px.

---

## 1. Tema, público y objetivo

- **Tema:** reservas y gestión diaria de una barbería de barrio en Sevilla, «Barbería Contrapelo».
- **Público:** clientes que reservan desde el móvil en un minuto, y los barberos, que usan el panel con una mano entre corte y corte.
- **Objetivo:** que el cliente reserve una hora libre real en 4 toques y que la barbería tenga la agenda, la caja y los clientes al día sin papel.

### Identidad

- **Nombre:** Barbería Contrapelo («a contrapelo» es pasar la navaja en contra del pelo: el apurado de verdad).
- **Lema:** «Pide tu hora. Llega y siéntate.»
- **Tono:** cercano y directo, de tú, con frases cortas. Algo de gracia de barrio, pero sin chistes en mensajes de error. Nunca «¡Ups!» ni «Algo salió mal».
- **Dirección ficticia:** Calle Inventada 12, Sevilla.
- **WhatsApp ficticio de la barbería:** 34 600 000 000 (marcador de posición; se cambia en `inc/config.php`).

---

## 2. Colores

Fondo frío azulado, tinta azul noche y el rojo del poste de barbero. Sin crema, sin terracota, sin verde ácido.

| Nombre | Hex | Uso |
|---|---|---|
| **Papel** | `#F4F6FA` | Fondo general |
| **Blanco** | `#FFFFFF` | Superficies (tarjetas, hojas, campos) |
| **Tinta** | `#16233A` | Texto principal, cabecera, botón principal, chip seleccionado |
| **Rojo poste** | `#C8102E` | Acento: botón de acción principal pública, errores, «cancelada» |
| **Azulejo** | `#1F5FAE` | Enlaces, anillo de foco, elementos seleccionables |
| **Pizarra** | `#4A5568` | Texto secundario, bordes de campos |

Colores de estado (solo para estados de cita, siempre acompañados de texto):

| Nombre | Hex | Uso |
|---|---|---|
| **Verde hecha** | `#1E7A4C` | Estado «Hecha», toasts de éxito |
| **Ámbar no vino** | `#8A5A00` | Estado «No vino» |
| **Línea** | `#D5DBE5` | Separadores decorativos (no se usa como borde de campo) |

### Contraste comprobado (WCAG 2.1, luminancia relativa)

| Texto sobre fondo | Ratio | AA texto normal (4.5) |
|---|---|---|
| Tinta sobre Papel | 14.5 : 1 | Sí |
| Tinta sobre Blanco | 15.7 : 1 | Sí |
| Blanco sobre Tinta | 15.7 : 1 | Sí |
| Pizarra sobre Papel | 6.9 : 1 | Sí |
| Pizarra sobre Blanco | 7.5 : 1 | Sí |
| Rojo poste sobre Blanco | 5.9 : 1 | Sí |
| Rojo poste sobre Papel | 5.5 : 1 | Sí |
| Blanco sobre Rojo poste | 5.9 : 1 | Sí |
| Azulejo sobre Blanco | 6.4 : 1 | Sí |
| Azulejo sobre Papel | 5.9 : 1 | Sí |
| Blanco sobre Azulejo | 6.4 : 1 | Sí |
| Verde hecha sobre Blanco | 5.3 : 1 | Sí |
| Blanco sobre Verde hecha | 5.3 : 1 | Sí |
| Ámbar no vino sobre Blanco | 5.9 : 1 | Sí |

Bordes de campos y chips en **Pizarra** (≥ 3:1 frente al fondo, requisito de componentes no textuales). **Línea** solo para separadores decorativos.

```css
:root{
  --papel:#F4F6FA; --blanco:#FFFFFF; --tinta:#16233A; --rojo:#C8102E;
  --azulejo:#1F5FAE; --pizarra:#4A5568; --verde:#1E7A4C; --ambar:#8A5A00; --linea:#D5DBE5;
  --radio:12px; --radio-chip:10px;
}
```

---

## 3. Tipografía

- **Bricolage Grotesque** (Google Fonts, licencia OFL), variable, pesos 500–800. Para titulares, precios, horas grandes y el nombre de la marca. Tiene carácter de rótulo pintado sin ser una fuente «de época».
- **Texto y formularios:** pila del sistema, sin descarga: `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`. Rápida y muy legible en móvil.
- **Carga:** mejor **autoalojar** el `woff2` (subconjunto latino) en `assets/fonts/` con `font-display: swap`. Así no hace falta ningún CDN. Si se usa Google Fonts, solo esa familia, con `preconnect`.
- Cifras (horas, precios, totales) con `font-variant-numeric: tabular-nums` para que no bailen.

### Escala (mobile-first, `rem` con base de 16 px)

| Token | Móvil | ≥ 900 px | Uso |
|---|---|---|---|
| `--t-xs` | 0.8125rem (13 px) | igual | Ayudas bajo campos, metadatos. Nunca más pequeño |
| `--t-s` | 0.9375rem (15 px) | igual | Texto secundario, etiquetas de navegación |
| `--t-m` | 1.0625rem (17 px) | igual | Texto base, botones, campos (≥ 16 px evita el zoom de iOS) |
| `--t-l` | 1.25rem (20 px) | 1.375rem | Títulos de tarjeta, nombre del servicio |
| `--t-xl` | 1.625rem (26 px) | 2rem | Título de pantalla (h1 del panel y de los pasos) |
| `--t-xxl` | 2.25rem (36 px) | 3.25rem | Titular de portada, total de caja |

Interlineado: 1.5 en el texto y 1.1 en los titulares. Bricolage con `letter-spacing: -0.01em` en los tamaños grandes. **Sin MAYÚSCULAS decorativas** ni antetítulos.

---

## 4. El detalle memorable: la barra-poste

**Una sola cosa:** el indicador de progreso de la reserva es un **poste de barbero tumbado**. Es una barra de 8 px bajo la cabecera, con franjas diagonales rojo poste, blanco y azulejo que se van llenando paso a paso (25 %, 50 %, 75 %, 100 %). Las franjas se deslizan despacio (`background-position`, 6 s, lineal, infinito), como un poste girando.

- Es el **mismo elemento** que indica «cargando» en toda la app (por ejemplo, mientras llegan las horas libres o se guarda algo en el panel). Una sola pieza visual que se reconoce enseguida.
- En la confirmación la barra llega al 100 % y hace **un único** barrido más rápido (0.8 s) antes de quedarse quieta.
- `prefers-reduced-motion: reduce` deja las franjas quietas. El progreso se sigue viendo por el ancho y por el texto «Paso 2 de 4».
- Accesibilidad: `role="progressbar"`, `aria-valuemin="1"`, `aria-valuemax="4"`, `aria-valuenow`, `aria-valuetext="Paso 2 de 4: barbero"`.

```css
.poste{height:8px;background:var(--linea);border-radius:0 4px 4px 0;overflow:hidden}
.poste__relleno{height:100%;width:var(--avance,25%);transition:width .4s ease;
  background:repeating-linear-gradient(-45deg,var(--rojo) 0 10px,#fff 10px 20px,var(--azulejo) 20px 30px,#fff 30px 40px);
  background-size:56.57px 100%;animation:girar 6s linear infinite}
@keyframes girar{to{background-position:56.57px 0}}
@media (prefers-reduced-motion:reduce){.poste__relleno{animation:none;transition:none}}
```

El resto de la interfaz es sobrio, así el poste destaca.

---

## 5. Componentes

Reglas comunes: zona táctil mínima de **48 × 48 px**, separación mínima de 8 px entre elementos tocables, radio de 12 px. **Sin sombras genéricas**: las superficies se separan con borde de 1 px Línea y fondo Blanco sobre Papel. Solo llevan sombra lo que flota: barra inferior, barra de acción fija y toasts.

### Foco visible (en todo)
```css
:focus-visible{outline:3px solid var(--azulejo);outline-offset:2px;border-radius:6px}
.sobre-tinta :focus-visible{outline-color:#fff}
```
Nunca `outline:none` sin un sustituto.

### Botones
| Tipo | Aspecto | Uso |
|---|---|---|
| **Principal** | Fondo Tinta, texto Blanco, 52 px de alto, ancho completo en móvil, Bricolage 600 | «Confirmar cita», «Guardar» |
| **Reserva** | Fondo Rojo poste, texto Blanco | Solo el «Reservar cita» de la portada |
| **Secundario** | Fondo Blanco, borde 2 px Tinta, texto Tinta | «Cambiar», «Ver semana» |
| **Fantasma** | Sin fondo, texto Azulejo subrayado al pasar | «Atrás», «Deshacer» |
| **Peligro** | Borde 2 px Rojo poste, texto Rojo; relleno rojo solo en la confirmación final | «Cancelar cita» |
| **WhatsApp** | Fondo Verde hecha, texto Blanco, icono de bocadillo en SVG genérico (no el logo oficial) | «Enviar por WhatsApp», «Recordar por WhatsApp» |

- Estados: `:hover` oscurece un 8 %, `:active` hace `scale(.98)` (sin animación si hay reduced-motion) y `disabled` usa opacidad .5 con `cursor:not-allowed`.
- Ocupado: `aria-busy="true"`, el texto cambia a «Guardando…» y el botón queda deshabilitado para evitar el doble envío.
- Ningún botón termina en flecha. Los iconos son solo de apoyo y van con `aria-hidden="true"`.

### Tarjetas de opción (servicios y barberos)
Cada opción es un `<button type="submit" name="servicio" value="3">` dentro de un formulario GET: un toque elige y avanza, también sin JavaScript.
- Fondo Blanco, borde 1 px Línea y una **banda izquierda de 4 px** que solo aparece en color Azulejo al pasar o enfocar la tarjeta.
- Contenido: nombre (Bricolage 600, `--t-l`), duración en Pizarra y precio alineado a la derecha (Bricolage 700).
- Hay variedad: el servicio más pedido lleva debajo una línea de texto «El que más se pide» en Pizarra, en cursiva, sin etiqueta ni mayúsculas.

### Chips de hora
- Rejilla `grid-template-columns: repeat(auto-fill, minmax(72px, 1fr))`. A 360 px salen 4 columnas de unos 76 px.
- Cada chip mide 48 px de alto, tiene borde 1.5 px Pizarra y fondo Blanco, con la hora en Bricolage 600 y cifras tabulares («10:15»).
- Seleccionado o pulsado: fondo Tinta y texto Blanco.
- Solo se pintan los huecos **libres**. No hay chips tachados ni deshabilitados que hagan ruido.
- Los chips se agrupan bajo los subtítulos «Mañana» y «Tarde» (h3), según las franjas del horario.

### Tira de días
Fila horizontal con scroll táctil (`overflow-x:auto` **dentro** de su contenedor, `scroll-snap-type:x mandatory`; la página nunca tiene scroll horizontal). Cada día es un botón de 64 × 64 con el nombre corto («mar») y el número («9»). Días cerrados: se muestran en Pizarra con el texto «Cerrado», no se pueden pulsar y llevan `aria-disabled`. El día elegido va en Tinta con texto Blanco. Los días sin huecos dicen «Lleno».

### Campos de formulario
Etiqueta siempre visible encima (nunca solo placeholder). Campo de 52 px de alto, borde 1.5 px Pizarra y radio 10. Para errores: borde Rojo, mensaje debajo en Rojo con `aria-describedby` y foco en el primer campo con error. Teléfono: `type="tel" inputmode="tel" autocomplete="tel"`. Nombre: `autocomplete="name"`.

### Chip de estado (citas)
Píldora con texto y punto de color: «Pendiente» (borde Pizarra, texto Tinta), «Hecha» (fondo Verde, texto Blanco), «No vino» (borde y texto Ámbar), «Cancelada» (texto Rojo, tachado solo en la hora de la tarjeta). El significado nunca depende solo del color.

### Barra de navegación inferior del panel (móvil)
- Fija abajo, 64 px más `env(safe-area-inset-bottom)`, fondo Tinta y 5 destinos de igual ancho: **Agenda, Caja, Clientes, Servicios, Ajustes**.
- Cada destino lleva icono SVG de 24 px y texto de 13 px, porque todas las etiquetas son siempre visibles. El activo lleva texto Blanco, icono Blanco y una raya de 3 px Rojo poste arriba, además de `aria-current="page"`. Los inactivos van en `#C9D3E3` sobre Tinta (10.9:1).
- Desde 900 px se convierte en **barra lateral izquierda** de 232 px, con el nombre de la marca arriba y «Salir» abajo.
- El `<main>` lleva `padding-bottom` para que la barra nunca tape contenido.

### Barra de acción fija (público, paso 4)
El botón «Confirmar cita» queda fijo abajo en móvil (zona del pulgar), sobre fondo Blanco con borde superior Línea. En escritorio se integra al final del formulario.

### Hoja inferior (panel)
Detalle de una cita y formularios cortos (nuevo servicio, nuevo cierre). Se hace con `<dialog>` nativo: en móvil sube desde abajo y en escritorio sale centrado con un máximo de 480 px. Tiene «Cerrar» visible y Escape lo cierra. El foco se queda atrapado dentro y vuelve al botón que la abrió. Sin JS, el enlace lleva a una página normal (`cita.php?id=`).

### Toasts
- Contenedor `role="status" aria-live="polite"` (para errores, `role="alert"`). En móvil aparecen abajo, encima de la barra de navegación; en escritorio, abajo a la derecha.
- Fondo Tinta con texto Blanco, y una banda de 4 px Verde (éxito) o Rojo (error) a la izquierda.
- Los de éxito duran 5 s. Los de error se quedan hasta que se cierran. Los que traen «Deshacer» duran 8 s.
- Vienen de mensajes flash en sesión (PRG: POST, redirección, GET), así funcionan también sin JS.

### Estados vacíos
Una frase útil y una acción. Ilustración mínima: una tijera dibujada con trazo SVG de 2 px en Pizarra, con `alt=""` porque es decorativa. Textos en la sección 8.

### Carga
- Barra-poste animada bajo la cabecera o encima de la zona que carga.
- Huecos de hora: 8 chips «fantasma» (fondo Línea, sin texto) mientras llega la respuesta, con `aria-busy="true"` en la rejilla y el texto oculto «Buscando horas libres…».
- Sin spinners circulares.

---

## 6. Estructura y pantallas

### 6.1 Mapa

```
PÚBLICO                                   PANEL (login)
index.php  (portada)                      panel/login.php
  └ reservar.php?paso=1  servicio          panel/agenda.php     (inicio)
      └ paso=2  barbero                    panel/cita.php?id=   (detalle sin JS)
          └ paso=3  día y hora             panel/caja.php
              └ paso=4  tus datos          panel/clientes.php
                  └ cita.php?t=TOKEN       panel/cliente.php?id=
                      (confirmación)       panel/servicios.php
cancelar.php  (por código o ?t=TOKEN)     panel/ajustes.php   (barberos, horario, cierres)
```

Los pasos 1 a 3 viajan por GET (`servicio`, `barbero`, `fecha`, `hora`), así que se pueden compartir, volver atrás con el botón del navegador funciona y no hace falta sesión. Solo el paso 4 hace POST.

### 6.2 Portada (`index.php`), móvil 360 px

```
┌────────────────────────────────┐
│ Contrapelo            Mi cita  │  cabecera Tinta, 56 px
├────────────────────────────────┤
│                                │
│  Pide tu hora.                 │  h1 Bricolage 36
│  Llega y siéntate.             │
│                                │
│  Corte, barba y afeitado a     │
│  navaja en Calle Inventada 12. │
│                                │
│ ┌────────────────────────────┐ │
│ │       Reservar cita        │ │  botón Reserva (rojo), 56 px
│ └────────────────────────────┘ │
│  Ya tengo cita: cambiarla o    │  enlace Azulejo
│  cancelarla                    │
│                                │
├────────────────────────────────┤
│  Servicios y precios           │  h2
│  Corte clásico   30 min   14 € │  lista simple, separadores Línea
│  Degradado       40 min   16 € │
│  Barba perfilada 20 min    9 € │
│  Corte + barba   50 min   22 € │
│  ...                           │
├────────────────────────────────┤
│  Cuándo abrimos                │  h2
│  Martes a viernes              │
│   10:00–14:00 · 17:00–20:30    │
│  Sábado  9:30–14:00            │
│  Domingo y lunes  cerrado      │
│  Hoy: abierto hasta las 20:30  │  línea calculada, en Verde
├────────────────────────────────┤
│  Calle Inventada 12, Sevilla   │  pie
│  Escríbenos por WhatsApp       │
└────────────────────────────────┘
```

Escritorio (≥ 900 px): dos columnas. A la izquierda el titular grande y los botones; a la derecha, «Servicios y precios» y «Cuándo abrimos» en una sola superficie blanca. El ancho máximo es 1100 px.

```
┌──────────────────────────────────────────────────────────────┐
│ Contrapelo                                         Mi cita   │
├──────────────────────────────────────────────────────────────┤
│                                 │  Servicios y precios        │
│  Pide tu hora.                  │  Corte clásico  30 min 14 € │
│  Llega y siéntate.              │  ...                        │
│                                 │                             │
│  [ Reservar cita ]              │  Cuándo abrimos             │
│  Ya tengo cita                  │  Mar–Vie 10–14 · 17–20:30   │
│                                 │  ...                        │
└──────────────────────────────────────────────────────────────┘
```

### 6.3 Paso 1: Servicio

```
┌────────────────────────────────┐
│ Atrás                Contrapelo│
│▓▓▓▓▓▓▓░░░░░░░░░░░░░░░░░░░░░░░░░│  barra-poste 25 %
│ Paso 1 de 4                    │  Pizarra 15
│ ¿Qué te hacemos?               │  h1
├────────────────────────────────┤
│ ┌────────────────────────────┐ │
│ │ Corte clásico          14 €│ │  tarjeta-botón, 1 toque y avanza
│ │ 30 min                     │ │
│ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │
│ │ Degradado              16 €│ │
│ │ 40 min                     │ │
│ │ El que más se pide         │ │  cursiva Pizarra
│ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │
│ │ Barba perfilada         9 €│ │
│ │ 20 min                     │ │
│ └────────────────────────────┘ │
│  ...                           │
└────────────────────────────────┘
```

### 6.4 Paso 2: Barbero

```
┌────────────────────────────────┐
│ Atrás                Contrapelo│
│▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░░░░░░░░░│  50 %
│ Paso 2 de 4                    │
│ ¿Con quién?                    │
│ ┌────────────────────────────┐ │
│ │ Degradado · 40 min · 16 €  │ │  resumen, enlace «Cambiar»
│ │                    Cambiar │ │
│ └────────────────────────────┘ │
├────────────────────────────────┤
│ ┌────────────────────────────┐ │
│ │ (R) Cualquiera             │ │  primera opción, la más rápida
│ │ Te damos la primera hora   │ │
│ │ libre de cualquier barbero │ │
│ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │
│ │ (R) Rafa                   │ │  (R) = monograma: inicial en
│ │ Degradados y diseño        │ │  círculo Tinta, no foto
│ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │
│ │ (M) Marina                 │ │
│ │ Barba y navaja             │ │
│ └────────────────────────────┘ │
└────────────────────────────────┘
```

Los barberos se representan con un **monograma** (inicial en un círculo de 44 px) y nunca con foto.

### 6.5 Paso 3: Día y hora

```
┌────────────────────────────────┐
│ Atrás                Contrapelo│
│▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓░░░░░░░░░│  75 %
│ Paso 3 de 4                    │
│ ¿Qué día y a qué hora?         │
│ Degradado · Cualquiera Cambiar │
├────────────────────────────────┤
│ Diciembre 2026                 │
│ ┌────┐┌────┐┌────┐┌────┐┌────┐ │  tira de días con scroll
│ │hoy ││mié ││jue ││vie ││sáb │ │  propio (no de página)
│ │ 3  ││ 4  ││ 5  ││ 6  ││ 7  │ │
│ └────┘└────┘└────┘└────┘└────┘ │
│                                │
│ Mañana                         │  h3
│ ┌─────┐┌─────┐┌─────┐┌─────┐   │
│ │10:00││10:15││11:30││11:45│   │  chips de 48 px de alto
│ └─────┘└─────┘└─────┘└─────┘   │
│ ┌─────┐                        │
│ │12:45│                        │
│ └─────┘                        │
│ Tarde                          │
│ ┌─────┐┌─────┐┌─────┐┌─────┐   │
│ │17:00││17:15││18:30││19:30│   │
│ └─────┘└─────┘└─────┘└─────┘   │
└────────────────────────────────┘
```

- Al cargar se selecciona el **primer día con huecos**. Con JS, cambiar de día pide `api/huecos.php` y repinta solo la rejilla (con la barra-poste como indicador de carga). Sin JS, cada día es un enlace GET.
- Si el día no tiene huecos: «Ese día ya está lleno. Prueba el {día siguiente con hueco}.», con un botón directo a ese día.
- Pulsar una hora avanza al paso 4.

### 6.6 Paso 4: Tus datos

```
┌────────────────────────────────┐
│ Atrás                Contrapelo│
│▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓│  100 % (aún sin barrido)
│ Paso 4 de 4                    │
│ Ya casi está                   │
│ ┌────────────────────────────┐ │
│ │ Viernes 5 de diciembre     │ │  resumen Bricolage
│ │ 17:15 · Degradado · 16 €   │ │
│ │ Con Rafa                   │ │
│ │                    Cambiar │ │
│ └────────────────────────────┘ │
│ Tu nombre                      │
│ ┌────────────────────────────┐ │
│ │                            │ │
│ └────────────────────────────┘ │
│ Tu móvil                       │
│ ┌────────────────────────────┐ │
│ │                            │ │
│ └────────────────────────────┘ │
│ Solo para avisarte de tu cita. │  ayuda 13 px
│ Nota para el barbero (opcional)│
│ ┌────────────────────────────┐ │
│ │                            │ │  textarea, 3 líneas, máx 200
│ └────────────────────────────┘ │
│ Ej.: «Vengo con mi hijo».      │
│                                │
├────────────────────────────────┤
│ ┌────────────────────────────┐ │  barra de acción fija
│ │      Confirmar cita        │ │
│ └────────────────────────────┘ │
└────────────────────────────────┘
```

Si al confirmar la hora ya se ha ocupado (otra persona reservó antes), el usuario vuelve al paso 3 con el mismo día y aparece el aviso «Esa hora se acaba de ocupar. Elige otra, te hemos guardado el día.».

### 6.7 Confirmación (`cita.php?t=TOKEN`)

```
┌────────────────────────────────┐
│ Contrapelo                     │
│▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓│  barrido único y se queda quieta
│                                │
│ Cita reservada, Javi.          │  h1
│                                │
│ ┌────────────────────────────┐ │
│ │ Viernes 5 de diciembre     │ │
│ │ 17:15                      │ │  hora en Bricolage 36
│ │ Degradado · 40 min · 16 €  │ │
│ │ Con Rafa                   │ │
│ │ Calle Inventada 12, Sevilla│ │
│ ├────────────────────────────┤ │
│ │ Tu código: K7M4QX          │ │  tabular, letter-spacing .1em
│ │ Lo necesitas para cancelar.│ │
│ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │
│ │   Enviar por WhatsApp      │ │  botón WhatsApp (a la barbería)
│ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │
│ │  Guardarla en mi WhatsApp  │ │  secundario (wa.me sin número:
│ └────────────────────────────┘ │  te la mandas a ti mismo)
│ ┌────────────────────────────┐ │
│ │  Añadir al calendario      │ │  secundario, descarga .ics
│ └────────────────────────────┘ │
│ ¿No puedes venir? Cancelar cita│  enlace Peligro
└────────────────────────────────┘
```

- El enlace `cita.php?t=TOKEN` **es** el enlace de gestión: quien lo tenga puede ver y cancelar la cita. El token tiene 32 caracteres hexadecimales aleatorios (`bin2hex(random_bytes(16))`).
- El `.ics` es opcional pero barato de hacer (`ics.php?t=TOKEN`, texto plano generado en PHP).

### 6.8 Cancelar (`cancelar.php`)

```
Sin token:                          Con token o código válido:
┌────────────────────────────────┐ ┌────────────────────────────────┐
│ Cambiar o cancelar tu cita     │ │ ¿Cancelamos tu cita?           │
│ Escribe el código que te dimos │ │ Viernes 5 de diciembre, 17:15  │
│ y tu móvil.                    │ │ Degradado con Rafa             │
│ Código                         │ │ ┌────────────────────────────┐ │
│ [ K7M4QX                     ] │ │ │      Sí, cancelar cita     │ │ Peligro relleno
│ Tu móvil                       │ │ └────────────────────────────┘ │
│ [                            ] │ │ ┌────────────────────────────┐ │
│ [        Buscar mi cita      ] │ │ │      No, la mantengo       │ │ Secundario
└────────────────────────────────┘ │ └────────────────────────────┘ │
                                   └────────────────────────────────┘
Hecho: «Cita cancelada. El hueco queda libre para otro.» + [Reservar otra cita]
```

- Hace falta el **código y el móvil** para que nadie cancele adivinando códigos. Se limita a 5 intentos fallidos por IP cada 15 minutos.
- Se puede cancelar hasta 2 horas antes (constante `CANCELAR_HASTA_MIN = 120`). Después aparece el mensaje: «Queda muy poco para tu cita. Escríbenos por WhatsApp y lo vemos.», con el botón de WhatsApp.
- «Cambiar» la cita = cancelar y reservar otra. No hay edición: el texto lo dice así, sin rodeos.

### 6.9 Panel: Login

```
┌────────────────────────────────┐
│                                │
│  Contrapelo                    │  Bricolage 26
│  Panel de la barbería          │
│                                │
│  Usuario                       │
│  [                           ] │  autocomplete="username"
│  Contraseña                    │
│  [                       Ver ] │  botón Ver/Ocultar, 48 px
│  [          Entrar           ] │
│                                │
│  Volver a la web               │
└────────────────────────────────┘
```

### 6.10 Panel: Agenda (inicio)

```
┌────────────────────────────────┐
│ Agenda              Rafa  Salir│  cabecera Tinta
│▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓│  (poste solo cuando carga)
│ ‹  Viernes 5 de dic.  ›    Hoy │  flechas de 48 px, «Hoy» vuelve
│ ┌──┐┌──┐┌──┐┌──┐┌──┐┌──┐┌──┐   │  semana: día y nº de citas
│ │L ││M ││X ││J ││V ││S ││D │   │
│ │– ││6 ││8 ││5 ││9 ││11││– │   │  «–» = cerrado
│ └──┘└──┘└──┘└──┘└──┘└──┘└──┘   │
│ [Todos] [Rafa] [Marina] [Toño] │  filtro por barbero (chips)
│ 9 citas · 3 hechas · 6 quedan  │
├────────────────────────────────┤
│ 10:00 ┃ Javi Ejemplo           │  tarjeta; banda izq. de estado
│ 10:40 ┃ Degradado · Rafa       │
│       ┃ «Vengo con mi hijo»    │  nota del cliente en cursiva
│       ┃ [Hecha]                │  chip de estado
├────────────────────────────────┤
│ 11:30 ┃ Pablo Prueba           │  pendiente
│ 12:20 ┃ Corte + barba · Marina │
│       ┃ ┌──────┐┌──────┐┌────┐ │
│       ┃ │Hecha ││No vino││ ⋯ │ │  acciones de 48 px; ⋯ = más
│       ┃ └──────┘└──────┘└────┘ │  (Cancelar, Recordar, Ver ficha)
│       ┃ [ Recordar por WhatsApp]│
├────────────────────────────────┤
│ ── 14:00 · cierre de mediodía ─│  separador de franja
│ ...                            │
├────────────────────────────────┤
│ Agenda  Caja Clientes Serv. Ajus│  barra inferior fija
└────────────────────────────────┘
```

- La **hora actual** se marca con una línea Rojo poste de 2 px entre tarjetas y el texto «Ahora · 11:52».
- Las tarjetas de citas pasadas y pendientes se resaltan con un borde Ámbar para que no se queden sin marcar.
- Al marcar «Hecha», «No vino» o «Cancelada», aparece un toast con «Deshacer», que devuelve la cita a pendiente. Así se evitan los diálogos de confirmación para cada toque.
- Un toque en el nombre abre la hoja de la cita: datos, teléfono (enlace `tel:`), nota del cliente, notas de la ficha y «Ver ficha».
- Un barbero que no es admin ve por defecto el filtro con su nombre.
- **Escritorio:** a la izquierda la lista del día, y a la derecha una columna con el resumen de la semana (7 filas: día, nº de citas, primera y última hora) y la caja de hoy en pequeño.

### 6.11 Panel: Caja

```
┌────────────────────────────────┐
│ Caja                           │
│ ‹  Viernes 5 de dic.  ›    Hoy │  o selector <input type=date>
├────────────────────────────────┤
│ Cobrado hoy                    │
│ 214 €                          │  Bricolage 36, tabular
│ 13 servicios · 2 no vinieron   │
├────────────────────────────────┤
│ Por servicio                   │  h2
│ Degradado        6     96 €    │  tabla real <table>
│ Corte + barba    3     66 €    │  barra horizontal fina Azulejo
│ Barba perfilada  4     36 €    │  proporcional al importe
│ ...                            │
├────────────────────────────────┤
│ Por barbero                    │
│ Rafa             7    118 €    │
│ Marina           6     96 €    │
├────────────────────────────────┤
│ Solo cuentan las citas hechas. │  nota Pizarra 13
└────────────────────────────────┘
```

Los importes salen del precio **guardado en la cita** al reservarla, así que cambiar el precio de un servicio no altera las cajas pasadas. Tablas con `<caption>` oculto visualmente y `scope="col"`.

### 6.12 Panel: Clientes

```
┌────────────────────────────────┐
│ Clientes                       │
│ ┌────────────────────────────┐ │
│ │ Buscar por nombre o móvil  │ │  type="search", busca al escribir
│ └────────────────────────────┘ │  (debounce 250 ms; sin JS: botón)
│ 128 clientes                   │
├────────────────────────────────┤
│ Javi Ejemplo                   │  fila completa tocable, 64 px
│ 600 000 001 · 14 visitas       │
├────────────────────────────────┤
│ Pablo Prueba                   │
│ 600 000 002 · Última: 28 nov.  │
├────────────────────────────────┤
│ ...                            │
│ [ Ver más ]                    │  paginación de 30 en 30
└────────────────────────────────┘
```

### 6.13 Panel: Ficha de cliente

```
┌────────────────────────────────┐
│ Atrás                          │
│ Javi Ejemplo                   │  h1
│ 600 000 001                    │  enlace tel:
│ [ Escribir por WhatsApp ]      │
│ ┌──────────┐┌──────────┐┌────┐ │  tres datos en línea, no
│ │ 14       ││ 212 €    ││ 2  │ │  tarjetas iguales: texto grande
│ │ visitas  ││ gastado  ││ no │ │  + etiqueta debajo
│ └──────────┘└──────────┘│vino│ │
│                         └────┘ │
│ Notas                          │  h2
│ ┌────────────────────────────┐ │
│ │ Degradado del 1, barba     │ │  textarea
│ │ perfilada. No le gusta la  │ │
│ │ cera.                      │ │
│ └────────────────────────────┘ │
│ [ Guardar notas ]              │
│                                │
│ Historial                      │  h2
│ 5 dic. 2026 · Degradado · Rafa │
│ 16 € · Pendiente               │
│ 21 nov. 2026 · Degradado · Rafa│
│ 16 € · Hecha                   │
│ ...                            │
└────────────────────────────────┘
```

El «gastado» solo suma las citas hechas. Las notas guardan con POST normal y un toast «Notas guardadas.».

### 6.14 Panel: Servicios

```
┌────────────────────────────────┐
│ Servicios        [ Nuevo ]     │
├────────────────────────────────┤
│ Corte clásico                  │
│ 30 min · 14 €       [ Editar ] │
├────────────────────────────────┤
│ Degradado                      │
│ 40 min · 16 €       [ Editar ] │
├────────────────────────────────┤
│ Desactivados (1)               │  <details> plegado
│  Tinte de barba · 30 min · 12 €│
│                   [ Activar ]  │
└────────────────────────────────┘

Hoja «Editar servicio»:
  Nombre        [ Degradado                 ]
  Duración      [ 40 ] min   (select 10–120, saltos de 5)
  Precio        [ 16,00 ] €  (inputmode="decimal", acepta coma)
  Descripción   [ opcional, 160 caracteres  ]
  [x] Visible en la web
  [ Guardar ]   Desactivar servicio
```

Desactivar **no borra**: el servicio desaparece de la web pero se mantiene en el historial y la caja. No hay botón de borrar.

### 6.15 Panel: Ajustes (barberos, horario, días cerrados)

Tres secciones en la misma página con anclas (`#barberos`, `#horario`, `#cierres`) y un índice de enlaces arriba.

```
┌────────────────────────────────┐
│ Ajustes                        │
│ Barberos · Horario · Cierres   │  enlaces ancla
├────────────────────────────────┤
│ Barberos             [ Nuevo ] │
│ (R) Rafa · admin               │
│     Mar Mié Jue Vie Sáb        │  días que trabaja
│                     [ Editar ] │
│ (M) Marina                     │
│     Mar Mié Jue Vie            │
├────────────────────────────────┤
│ Horario de apertura            │
│ Lunes      [ ] Abierto         │  interruptor (checkbox)
│ Martes     [x] Abierto         │
│   10:00 – 14:00         Quitar │  <input type="time" step=900>
│   17:00 – 20:30         Quitar │
│   + Añadir franja              │
│ ...                            │
│ [ Guardar horario ]            │
├────────────────────────────────┤
│ Días cerrados        [ Añadir ]│
│ 8 dic. 2026 · Festivo   Quitar │
│ 25 dic. 2026 · Navidad  Quitar │
└────────────────────────────────┘

Hoja «Editar barbero»:
  Nombre           [ Rafa ]
  Especialidad     [ Degradados y diseño ]  (se ve en la web)
  Días que trabaja [x]L [x]M ... (checkboxes como chips de 48 px)
  Usuario          [ rafa ]     (vacío = sin acceso al panel)
  Nueva contraseña [        ]   (vacía = no cambiar; mín. 10)
  Rol              ( ) Barbero  ( ) Admin
  [x] Activo (acepta citas)
  [ Guardar ]
```

Solo el rol **admin** puede ver y editar Servicios y Ajustes. Para un barbero, la barra inferior muestra 3 destinos (Agenda, Caja, Clientes).

### 6.16 Estructura en escritorio (panel)

```
┌──────────┬──────────────────────────────────────────────────┐
│Contrapelo│ Agenda · Viernes 5 de diciembre        ‹  Hoy  › │
│          ├─────────────────────────────┬────────────────────┤
│ Agenda   │ 10:00 Javi Ejemplo   Hecha  │ Semana             │
│ Caja     │ 11:30 Pablo Prueba  [Hecha] │ Mar 3   6 citas    │
│ Clientes │       [No vino] [⋯]         │ Mié 4   8 citas    │
│ Servicios│ ...                         │ ...                │
│ Ajustes  │                             │ Caja de hoy  214 € │
│          │                             │                    │
│ Salir    │                             │                    │
└──────────┴─────────────────────────────┴────────────────────┘
```

---

## 7. Lógica clave para el programador

### Cálculo de huecos (`inc/huecos.php`)
1. Entrada: `servicio_id`, `barbero_id` (o 0 = cualquiera) y `fecha`.
2. Si `fecha` está en `dias_cerrados`, o no tiene filas en `horario` para su día de la semana (`date('N')`), no hay huecos.
3. Barberos candidatos: los activos que trabajan ese día (`FIND_IN_SET(N, dias_trabajo)`), o solo el elegido.
4. Para cada franja del horario, se generan inicios cada **15 min** (`PASO_MIN`) mientras `inicio + duración <= fin_franja`. Un servicio no puede pasar el cierre de mediodía.
5. Se descartan los inicios anteriores a `ahora + 30 min` (`ANTELACION_MIN`) y las fechas a más de 30 días (`DIAS_VISTA`).
6. Un inicio está libre para un barbero si no hay ninguna cita suya con `estado IN ('pendiente','hecha')` que cumpla `inicio < nuevo_fin AND fin > nuevo_inicio`.
7. Con «cualquiera», el hueco aparece si **al menos un** barbero está libre.
8. Se cargan todas las citas del día en **una** consulta y se cruzan en PHP (sin una consulta por chip).

### Reserva sin solapes
Dentro de una transacción:
1. `SELECT id FROM barberos WHERE id IN (...) FOR UPDATE` bloquea a los barberos candidatos.
2. Se vuelve a comprobar el solape con la consulta del punto 6.
3. Con «cualquiera», se asigna el barbero libre con **menos citas ese día**; si empatan, el de menor `orden`.
4. Se hace upsert del cliente por teléfono normalizado (el nombre se actualiza solo si estaba vacío).
5. Se inserta la cita con el precio y la duración copiados del servicio, y con su `codigo` y `token`.
6. `COMMIT`. Si no hay hueco, `ROLLBACK` y vuelta al paso 3 con su aviso.

### Teléfono y WhatsApp
- Se normaliza quitando todo lo que no sea dígito. Un número de 9 cifras que empieza por 6, 7, 8 o 9 recibe el prefijo `34`. Se guarda como `34600000001`. Se muestra como `600 000 001`.
- Validación: 9 dígitos españoles o 11 empezando por 34. Mensaje: «Escribe un móvil de 9 cifras, por ejemplo 600 000 000.»
- Enlace: `https://wa.me/{numero}?text={rawurlencode(texto)}`, con `target="_blank" rel="noopener"` y el texto visible «Enviar por WhatsApp» (más «(se abre WhatsApp)» oculto visualmente).

### Códigos
- `codigo`: 6 caracteres del alfabeto `ABCDEFGHJKMNPQRSTUVWXYZ23456789` (sin 0/O ni 1/I/L), generados con `random_int`, `UNIQUE` y reintento si chocan.
- `token`: `bin2hex(random_bytes(16))`.

### Seguridad
- PDO con `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `utf8mb4`, y siempre consultas preparadas.
- `e()` = `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')` en **toda** salida.
- Token CSRF en todos los POST, del público y del panel.
- Login con `password_verify`, `session_regenerate_id(true)` al entrar, cookie `HttpOnly` y `SameSite=Lax`, y 5 intentos por IP cada 15 minutos (tabla `intentos`). Si `password_needs_rehash`, se vuelve a guardar el hash.
- Zona horaria `Europe/Madrid` en PHP (`date_default_timezone_set`) y en la conexión (`SET time_zone = '+01:00'` no vale en verano: mejor calcular todo en PHP y guardar DATETIME local).
- Fechas en español con arrays propios de días y meses (no depender de `setlocale` ni de la extensión intl en XAMPP).
- `instalar.php` crea las tablas, carga los datos de ejemplo y genera el hash del admin con `password_hash`. Después se bloquea a sí mismo (si ya existen tablas, no hace nada) y avisa: «Borra instalar.php.».

### Accesibilidad y rendimiento
- Un `<h1>` por pantalla, `<main>`, `<nav aria-label="Panel">` y un enlace «Saltar al contenido».
- Todo funciona sin JS (formularios GET/POST). `assets/js/app.js` (menos de 10 KB, sin dependencias) solo mejora: huecos con `fetch`, `<dialog>`, «Deshacer», buscador al teclear y doble envío bloqueado.
- Iconos en un sprite SVG inline, `aria-hidden="true"`, y siempre con texto al lado. El monograma lleva `aria-hidden` porque el nombre ya está escrito. La tijera de los estados vacíos lleva `alt=""` porque es decorativa.
- `prefers-reduced-motion`: sin animación del poste, sin transiciones de hojas ni de toasts.
- `<meta name="viewport" content="width=device-width, initial-scale=1">` (sin bloquear el zoom). `html{-webkit-text-size-adjust:100%}` y `body{overflow-x:clip}` como red de seguridad; las tiras con scroll tienen el suyo propio.
- Un solo CSS (menos de 25 KB) y como mucho una fuente. Objetivo: la portada pesa menos de 100 KB.

---

## 8. Textos de la interfaz

### Público: generales
| Sitio | Texto |
|---|---|
| `<title>` portada | Barbería Contrapelo · Reserva tu cita en Sevilla |
| Cabecera, enlace | Mi cita |
| Saltar | Saltar al contenido |
| H1 portada | Pide tu hora. Llega y siéntate. |
| Entradilla | Corte, barba y afeitado a navaja en Calle Inventada 12, Sevilla. |
| Botón principal | Reservar cita |
| Enlace secundario | Ya tengo cita: cambiarla o cancelarla |
| H2 | Servicios y precios |
| H2 | Cuándo abrimos |
| Estado abierto | Hoy: abierto hasta las {20:30} |
| Estado cerrado | Hoy cerramos. Abrimos el {martes} a las {10:00}. |
| Pie | Escríbenos por WhatsApp |
| Volver | Atrás |
| Cambiar selección | Cambiar |
| Progreso | Paso {n} de 4 |

### Pasos
| Paso | Título | Ayuda / extra |
|---|---|---|
| 1 | ¿Qué te hacemos? | Servicio destacado: «El que más se pide» |
| 2 | ¿Con quién? | «Cualquiera»: «Te damos la primera hora libre de cualquier barbero» |
| 3 | ¿Qué día y a qué hora? | Subtítulos «Mañana» / «Tarde»; días «Cerrado» / «Lleno»; «hoy», «mañana» |
| 4 | Ya casi está | Campos: «Tu nombre», «Tu móvil» (ayuda: «Solo para avisarte de tu cita.»), «Nota para el barbero (opcional)» (ayuda: «Ej.: «Vengo con mi hijo».») |
| Botón paso 4 | Confirmar cita | Ocupado: «Reservando…» |

### Mensajes del flujo
| Caso | Texto |
|---|---|
| Cargando huecos (oculto) | Buscando horas libres… |
| Día lleno | Ese día ya está lleno. Prueba el {jueves 4}. · Botón: Ver el {jueves 4} |
| Sin huecos en 30 días | No nos quedan horas en las próximas semanas con este barbero. · Botón: Probar con cualquiera |
| Hora ocupada al confirmar | Esa hora se acaba de ocupar. Elige otra, te hemos guardado el día. |
| Nombre vacío | Escribe tu nombre para saber a quién llamamos. |
| Móvil no válido | Escribe un móvil de 9 cifras, por ejemplo 600 000 000. |
| Nota larga | La nota puede tener hasta 200 caracteres. |
| Error genérico | No hemos podido guardar la cita. Inténtalo otra vez en un momento. |

### Confirmación
| Sitio | Texto |
|---|---|
| H1 | Cita reservada, {Javi}. |
| Código | Tu código: {K7M4QX} · Lo necesitas para cancelar. |
| Botón WhatsApp | Enviar por WhatsApp |
| Botón secundario | Guardarla en mi WhatsApp |
| Botón secundario | Añadir al calendario |
| Enlace | ¿No puedes venir? Cancelar cita |
| Aviso de guardar | Guarda esta página: desde aquí puedes cancelar. |

**Texto de WhatsApp a la barbería (prellenado):**
```
Hola, Contrapelo. He reservado {Degradado} el {viernes 5 de diciembre} a las {17:15} con {Rafa}. A nombre de {Javi}. Código: {K7M4QX}.
```
**Texto «Guardarla en mi WhatsApp»:**
```
Mi cita en Barbería Contrapelo: {Degradado}, {viernes 5 de diciembre} a las {17:15} con {Rafa}. Calle Inventada 12, Sevilla. Para cancelar: {BASE_URL}/cita.php?t={token}
```

### Cancelar
| Sitio | Texto |
|---|---|
| H1 sin token | Cambiar o cancelar tu cita |
| Entradilla | Escribe el código que te dimos y tu móvil. |
| Campos | Código · Tu móvil |
| Botón | Buscar mi cita |
| No encontrada | No encontramos ninguna cita con ese código y ese móvil. Revisa los dos. |
| Demasiados intentos | Demasiados intentos. Espera 15 minutos y vuelve a probar. |
| H1 confirmar | ¿Cancelamos tu cita? |
| Botones | Sí, cancelar cita · No, la mantengo |
| Hecho | Cita cancelada. El hueco queda libre para otro. · Botón: Reservar otra cita |
| Ya cancelada | Esta cita ya estaba cancelada. |
| Ya pasada | Esta cita ya pasó. |
| Fuera de plazo | Queda muy poco para tu cita. Escríbenos por WhatsApp y lo vemos. · Botón: Escribir por WhatsApp |
| Nota sobre cambiar | Para cambiar de hora, cancela esta y reserva otra. Tardas un minuto. |

### Panel: generales
| Sitio | Texto |
|---|---|
| Login H1 | Contrapelo · Panel de la barbería |
| Campos | Usuario · Contraseña · Ver / Ocultar |
| Botón | Entrar |
| Error login | Usuario o contraseña incorrectos. |
| Bloqueo | Demasiados intentos. Espera 15 minutos. |
| Enlace | Volver a la web |
| Navegación | Agenda · Caja · Clientes · Servicios · Ajustes |
| Salir | Salir |
| Sesión caducada | Tu sesión ha caducado. Vuelve a entrar. |
| CSRF falla | La página llevaba mucho rato abierta. Repite la acción. |

### Agenda
| Sitio | Texto |
|---|---|
| H1 | Agenda |
| Navegación de día | Día anterior · Día siguiente · Hoy (`aria-label` en las flechas) |
| Filtro | Todos · {Rafa} · {Marina} · {Toño} |
| Resumen | {9} citas · {3} hechas · {6} quedan |
| Marca de hora | Ahora · {11:52} |
| Separador | {14:00} · cierre de mediodía |
| Acciones | Hecha · No vino · Cancelar · Recordar por WhatsApp · Ver ficha |
| Menú «⋯» (`aria-label`) | Más acciones para la cita de {Pablo Prueba} |
| Estados | Pendiente · Hecha · No vino · Cancelada |
| Cancelada por cliente | Cancelada por el cliente |
| Pendiente sin marcar (pasada) | Sin marcar |
| Toast hecha | Cita de {Pablo} marcada como hecha. · Deshacer |
| Toast no vino | {Pablo} no vino. Queda en su ficha. · Deshacer |
| Toast cancelada | Cita de {Pablo} cancelada. El hueco queda libre. · Deshacer |
| Toast deshecho | Vuelve a estar pendiente. |
| Vacío (día abierto) | Hoy no hay citas todavía. Buen momento para un café. · Botón: Ver mañana |
| Vacío (día cerrado) | Este día está cerrado. · Botón: Ir al próximo día abierto |
| Vacío (filtro) | {Marina} no tiene citas este día. · Botón: Ver todos |

**Recordatorio de WhatsApp al cliente:**
```
Hola, {Pablo}. Te recordamos tu cita en Barbería Contrapelo: {Corte + barba} el {viernes 5 de diciembre} a las {11:30} con {Marina}. Si no puedes venir, cancélala aquí: {BASE_URL}/cita.php?t={token} ¡Hasta luego!
```

### Caja
| Sitio | Texto |
|---|---|
| H1 | Caja |
| Total | Cobrado {hoy / el viernes 5} · {214 €} |
| Subtotal | {13} servicios · {2} no vinieron |
| H2 | Por servicio · Por barbero |
| Columnas | Servicio / Barbero · Nº · Importe |
| Nota | Solo cuentan las citas hechas. |
| Vacío | Aún no hay nada cobrado este día. Marca las citas como hechas en la Agenda. · Botón: Ir a la agenda |

Formato de dinero: `number_format($cent/100, 2, ',', '.')` y, si los céntimos son 0, sin decimales: «16 €», «16,50 €».

### Clientes y ficha
| Sitio | Texto |
|---|---|
| H1 | Clientes |
| Buscador (label) | Buscar por nombre o móvil |
| Contador | {128} clientes / {3} resultados |
| Fila | {600 000 001} · {14} visitas · Última: {28 nov.} |
| Paginación | Ver más |
| Vacío (sin clientes) | Aún no hay clientes. Aparecerán solos con la primera reserva. |
| Vacío (búsqueda) | Nadie coincide con «{texto}». Prueba con el móvil. |
| Ficha: datos | {14} visitas · {212 €} gastado · {2} no vino |
| Ficha: H2 | Notas · Historial |
| Ayuda notas | Lo que conviene recordar: tipo de corte, número de máquina, alergias… |
| Botón | Guardar notas |
| Toast | Notas guardadas. |
| Botón | Escribir por WhatsApp |
| Historial vacío | Todavía no tiene citas. |

### Servicios
| Sitio | Texto |
|---|---|
| H1 | Servicios |
| Botón | Nuevo |
| Fila | {40} min · {16 €} · Editar |
| Plegable | Desactivados ({1}) |
| Formulario | Nombre · Duración (min) · Precio (€) · Descripción (opcional) · Visible en la web |
| Botones | Guardar · Desactivar servicio · Activar |
| Toasts | Servicio guardado. · «{Degradado}» ya no se ve en la web. · «{Degradado}» vuelve a estar visible. |
| Errores | Ponle un nombre. · La duración va de 10 a 120 minutos. · Escribe un precio, por ejemplo 14,50. |
| Aviso de citas futuras al desactivar | Tiene {3} citas pendientes. Se mantienen; solo deja de ofrecerse. |
| Vacío | Aún no hay servicios. Crea el primero para abrir las reservas. · Botón: Crear servicio |

### Ajustes
| Sitio | Texto |
|---|---|
| H1 | Ajustes |
| H2 | Barberos · Horario de apertura · Días cerrados |
| Barbero: campos | Nombre · Especialidad (se ve en la web) · Días que trabaja · Usuario (vacío = sin acceso al panel) · Nueva contraseña (vacía = no cambiar) · Rol: Barbero / Admin · Activo (acepta citas) |
| Contraseña corta | La contraseña necesita al menos 10 caracteres. |
| Usuario repetido | Ese usuario ya existe. |
| Último admin | Tiene que quedar al menos un admin activo. |
| Horario | Abierto · Añadir franja · Quitar · Guardar horario |
| Franja mal | La hora de cierre tiene que ser posterior a la de apertura. |
| Franjas solapadas | Las franjas del {martes} se pisan. Revísalas. |
| Cierre: campos | Fecha · Motivo (opcional) |
| Botones | Añadir · Quitar |
| Cierre con citas | Ese día hay {4} citas pendientes. Avisa a los clientes desde la Agenda antes de cerrarlo. · Botones: Cerrar igualmente · Volver |
| Toasts | Barbero guardado. · Horario guardado. · Día cerrado añadido. · Día cerrado quitado. |
| Vacío cierres | No hay días cerrados próximos. |

---

## 9. Estructura de archivos

```
webs/barberia-citas/
├── index.php              Portada
├── reservar.php           Asistente (paso 1–4 por GET; POST final)
├── cita.php               Confirmación / gestión por token
├── cancelar.php           Buscar por código + móvil, y cancelar
├── ics.php                Descarga .ics de una cita (?t=token)
├── api/
│   └── huecos.php         GET servicio, barbero, fecha -> JSON {fecha, manana:[], tarde:[]}
├── panel/
│   ├── login.php
│   ├── logout.php         (POST con CSRF)
│   ├── index.php          Redirige a agenda.php
│   ├── agenda.php
│   ├── cita.php           Detalle de una cita (fallback sin JS)
│   ├── cita-estado.php    POST: hecha / no_presentado / cancelada / pendiente (deshacer)
│   ├── caja.php
│   ├── clientes.php
│   ├── cliente.php        Ficha + POST notas
│   ├── servicios.php      Lista + POST crear/editar/activar/desactivar
│   └── ajustes.php        Barberos, horario y cierres (solo admin)
├── inc/
│   ├── config.php         DB, BASE_URL, WHATSAPP_BARBERIA, constantes, zona horaria
│   ├── db.php             Conexión PDO única (función db())
│   ├── auth.php           requiere_login(), requiere_admin(), usuario_actual()
│   ├── csrf.php           csrf_campo(), csrf_comprobar()
│   ├── flash.php          flash('ok'|'error', texto, deshacer_url?)
│   ├── helpers.php        e(), dinero(), fecha_larga(), fecha_corta(), tel_normalizar(),
│   │                      tel_mostrar(), wa_link(), codigo_cita(), redirigir()
│   ├── huecos.php         huecos_del_dia(), barbero_libre(), dia_abierto()
│   ├── citas.php          crear_cita() con transacción, cambiar_estado()
│   └── plantillas/
│       ├── cabecera-publica.php, pie-publico.php
│       ├── cabecera-panel.php, nav-panel.php, pie-panel.php
│       ├── poste.php      La barra-poste (parámetro: paso o "cargando")
│       ├── toast.php, vacio.php
│       └── iconos.svg.php Sprite SVG inline
├── assets/
│   ├── css/estilos.css    Mobile-first; puntos de corte 600 px y 900 px
│   ├── js/app.js          Mejora progresiva, sin dependencias
│   └── fonts/bricolage-grotesque-latin.woff2
├── sql/
│   ├── esquema.sql
│   └── datos-ejemplo.sql
└── instalar.php           Crea tablas + datos + admin; se bloquea si ya existe
```

Constantes de `inc/config.php`: `PASO_MIN=15`, `ANTELACION_MIN=30`, `DIAS_VISTA=30`, `CANCELAR_HASTA_MIN=120`, `WHATSAPP_BARBERIA='34600000000'` (ficticio), `NOMBRE_NEGOCIO='Barbería Contrapelo'`, `DIRECCION='Calle Inventada 12, Sevilla'`.

---

## 10. Base de datos (MySQL, InnoDB, utf8mb4_spanish_ci)

```sql
CREATE TABLE servicios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(80)  NOT NULL,
  descripcion   VARCHAR(160) NULL,
  duracion_min  SMALLINT UNSIGNED NOT NULL,          -- 10..120
  precio_cent   INT UNSIGNED NOT NULL,               -- 1600 = 16,00 €
  destacado     TINYINT(1) NOT NULL DEFAULT 0,       -- «El que más se pide»
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  orden         SMALLINT NOT NULL DEFAULT 0,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE barberos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(60) NOT NULL,
  especialidad   VARCHAR(80) NULL,
  dias_trabajo   VARCHAR(13) NOT NULL DEFAULT '2,3,4,5,6', -- ISO: 1=lunes … 7=domingo
  usuario        VARCHAR(40) NULL UNIQUE,                  -- NULL = sin acceso al panel
  password_hash  VARCHAR(255) NULL,
  rol            ENUM('barbero','admin') NOT NULL DEFAULT 'barbero',
  activo         TINYINT(1) NOT NULL DEFAULT 1,
  orden          SMALLINT NOT NULL DEFAULT 0,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE horario (               -- varias filas por día = varias franjas; sin filas = cerrado
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dia_semana   TINYINT UNSIGNED NOT NULL,   -- 1..7
  hora_inicio  TIME NOT NULL,
  hora_fin     TIME NOT NULL,
  INDEX (dia_semana)
);

CREATE TABLE dias_cerrados (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fecha   DATE NOT NULL UNIQUE,
  motivo  VARCHAR(80) NULL
);

CREATE TABLE clientes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(80) NOT NULL,
  telefono   VARCHAR(15) NOT NULL UNIQUE,   -- normalizado: 34600000001
  notas      TEXT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (nombre)
);

CREATE TABLE citas (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id     INT UNSIGNED NOT NULL,
  barbero_id     INT UNSIGNED NOT NULL,
  servicio_id    INT UNSIGNED NOT NULL,
  inicio         DATETIME NOT NULL,
  fin            DATETIME NOT NULL,
  duracion_min   SMALLINT UNSIGNED NOT NULL,     -- copia al reservar
  precio_cent    INT UNSIGNED NOT NULL,          -- copia al reservar (base de la caja)
  estado         ENUM('pendiente','hecha','cancelada','no_presentado') NOT NULL DEFAULT 'pendiente',
  cancelada_por  ENUM('cliente','barberia') NULL,
  nota_cliente   VARCHAR(200) NULL,
  codigo         CHAR(6)  NOT NULL UNIQUE,
  token          CHAR(32) NOT NULL UNIQUE,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_barbero_inicio (barbero_id, inicio),
  INDEX idx_inicio (inicio),
  INDEX idx_cliente (cliente_id, inicio),
  FOREIGN KEY (cliente_id)  REFERENCES clientes(id),
  FOREIGN KEY (barbero_id)  REFERENCES barberos(id),
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);

CREATE TABLE intentos (                       -- límite de login y de búsqueda de cita
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo       ENUM('login','cancelar') NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (tipo, ip, creado_en)
);
```

### Datos de ejemplo (ficticios)

Teléfonos de la serie `600 000 0xx`: son **marcadores de posición** para pruebas y no se deben usar para enviar mensajes reales. Los nombres llevan apellidos tipo «Ejemplo» o «Prueba» para que se vea que son inventados.

```sql
INSERT INTO servicios (nombre, descripcion, duracion_min, precio_cent, destacado, orden) VALUES
('Corte clásico',    'Tijera y máquina, lavado incluido',       30, 1400, 0, 1),
('Degradado',        'Fade a máquina con acabado a navaja',     40, 1600, 1, 2),
('Barba perfilada',  'Arreglo y perfilado con navaja',          20,  900, 0, 3),
('Corte + barba',    'Corte clásico o degradado y barba',       50, 2200, 0, 4),
('Rapado a máquina', 'Un solo número, todo igual',              15,  800, 0, 5),
('Afeitado a navaja','Toalla caliente y afeitado a contrapelo', 30, 1300, 0, 6);
INSERT INTO servicios (nombre, duracion_min, precio_cent, activo, orden) VALUES
('Tinte de barba', 30, 1200, 0, 7);

-- password_hash lo genera instalar.php (no se guarda un hash fijo en el repo).
-- Contraseña de demo (solo local): admin / demo1234 y marina / demo1234. Cambiarlas en Ajustes antes de usar la app fuera del ordenador.
INSERT INTO barberos (nombre, especialidad, dias_trabajo, usuario, rol, orden) VALUES
('Rafa',   'Degradados y diseño', '2,3,4,5,6', 'admin',  'admin',   1),
('Marina', 'Barba y navaja',      '2,3,4,5',   'marina', 'barbero', 2),
('Toño',   'Corte clásico',       '3,4,5,6',   NULL,     'barbero', 3);

INSERT INTO horario (dia_semana, hora_inicio, hora_fin) VALUES
(2,'10:00','14:00'),(2,'17:00','20:30'),
(3,'10:00','14:00'),(3,'17:00','20:30'),
(4,'10:00','14:00'),(4,'17:00','20:30'),
(5,'10:00','14:00'),(5,'17:00','20:30'),
(6,'09:30','14:00');
-- Lunes (1) y domingo (7): sin filas = cerrado.

INSERT INTO dias_cerrados (fecha, motivo) VALUES
('2026-12-08','Festivo'), ('2026-12-24','Nochebuena'), ('2026-12-25','Navidad');

INSERT INTO clientes (nombre, telefono, notas) VALUES
('Javi Ejemplo',    '34600000001', 'Degradado del 1, barba perfilada. No le gusta la cera.'),
('Pablo Prueba',    '34600000002', 'Raya a la izquierda marcada con navaja.'),
('Álvaro Ficticio', '34600000003', NULL),
('Sergio Demo',     '34600000004', 'Piel sensible: afeitado sin alcohol.'),
('Lucas Inventado', '34600000005', 'Viene con su hijo (corte infantil).');

INSERT INTO citas (cliente_id, barbero_id, servicio_id, inicio, fin, duracion_min, precio_cent, estado, nota_cliente, codigo, token) VALUES
(1,1,2,'2026-11-21 10:00','2026-11-21 10:40',40,1600,'hecha',NULL,'H3QW7P','0f1e2d3c4b5a69788796a5b4c3d2e1f0'),
(2,2,4,'2026-11-28 17:00','2026-11-28 17:50',50,2200,'hecha',NULL,'M8TZ2K','1a2b3c4d5e6f708192a3b4c5d6e7f809'),
(4,2,6,'2026-11-28 18:00','2026-11-28 18:30',30,1300,'no_presentado',NULL,'R4NB9X','2b3c4d5e6f708192a3b4c5d6e7f8091a'),
(1,1,2,'2026-12-05 17:15','2026-12-05 17:55',40,1600,'pendiente',NULL,'K7M4QX','3c4d5e6f708192a3b4c5d6e7f8091a2b'),
(2,2,4,'2026-12-05 11:30','2026-12-05 12:20',50,2200,'pendiente',NULL,'P2VC6J','4d5e6f708192a3b4c5d6e7f8091a2b3c'),
(5,3,1,'2026-12-05 10:00','2026-12-05 10:30',30,1400,'pendiente','Vengo con mi hijo','W9DF3T','5e6f708192a3b4c5d6e7f8091a2b3c4d'),
(3,3,3,'2026-12-04 19:00','2026-12-04 19:20',20, 900,'cancelada',NULL,'Z5GH8N','6f708192a3b4c5d6e7f8091a2b3c4d5e');
UPDATE citas SET cancelada_por='cliente' WHERE codigo='Z5GH8N';
```

### Consultas de referencia
- **Caja del día:** `SELECT s.nombre, COUNT(*) n, SUM(c.precio_cent) total FROM citas c JOIN servicios s ON s.id=c.servicio_id WHERE c.estado='hecha' AND c.inicio >= :d AND c.inicio < :d + INTERVAL 1 DAY GROUP BY s.id ORDER BY total DESC` (y lo mismo agrupando por barbero).
- **Ficha:** `SUM(precio_cent) WHERE estado='hecha'` para el gasto, `COUNT(*) WHERE estado='hecha'` para las visitas y `COUNT(*) WHERE estado='no_presentado'` para los «no vino».
- **Buscador:** `WHERE nombre LIKE :q OR telefono LIKE :t`, donde `:t` es el texto ya normalizado a dígitos. `LIMIT 30 OFFSET :o`.

---

## 11. Lista de comprobación antes de dar por terminado

- [ ] A 360 px no hay scroll horizontal en ninguna pantalla (probar con nombres largos y la tira de días).
- [ ] Todos los elementos tocables miden ≥ 48 px y el foco se ve con teclado en todos.
- [ ] La reserva completa funciona con JS desactivado.
- [ ] Dos reservas simultáneas a la misma hora: una entra y la otra recibe «Esa hora se acaba de ocupar».
- [ ] Un servicio de 50 min no aparece a las 13:30 si la franja cierra a las 14:00.
- [ ] Con «Reducir movimiento» activado, el poste no se mueve.
- [ ] Cambiar el precio de un servicio no cambia la caja de días anteriores.
- [ ] Un barbero sin rol admin no puede abrir `servicios.php` ni `ajustes.php` escribiendo la URL (responde 403 y le lleva a la Agenda).

---

## Resumen en 5 líneas

1. **Barbería Contrapelo** (ficticia): papel `#F4F6FA`, tinta `#16233A`, rojo poste `#C8102E` y azulejo `#1F5FAE`, todo AA comprobado; Bricolage Grotesque para titulares y fuente del sistema para el texto.
2. Reserva pública en 4 pasos por GET (servicio, barbero o «Cualquiera», día y hora, datos) con tarjetas y chips que avanzan con un toque; huecos cada 15 min dentro de las franjas y sin solapes, con transacción `FOR UPDATE` al confirmar.
3. La confirmación da el código y el enlace con token, más WhatsApp (`wa.me`) a la barbería y a uno mismo, un `.ics` y la opción de cancelar con código y móvil hasta 2 h antes.
4. Panel con login (`password_hash`), barra inferior en móvil y lateral en escritorio: Agenda (estados con «Deshacer» y recordatorio por WhatsApp), Caja (solo citas hechas, por servicio y por barbero), Clientes (buscador y ficha con notas), Servicios y Ajustes (solo admin).
5. Detalle memorable único: la barra-poste de barbero como progreso y como indicador de carga, quieta con `prefers-reduced-motion`; todo funciona sin JS, foco visible, objetivos táctiles de 48 px y nada de scroll horizontal a 360 px.
