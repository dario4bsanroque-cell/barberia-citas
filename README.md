# Barbería Contrapelo · Microapp de citas

Microapp de reserva de citas para una barbería de barrio, hecha en PHP 8 y MySQL sin frameworks. El cliente reserva una hora libre real en 4 pasos desde el móvil, y la barbería gestiona agenda, caja y clientes desde un panel.

**[▶ Probar la demo](https://dario4bsanroque-cell.github.io/barberia-demo/)** · las pantallas reales de la app con datos inventados (reservar y entrar al panel funcionan, pero no se guarda nada).

**Hecha con agentes de IA.** La creé con mi «fábrica de webs»: cinco agentes de Claude Code (diseñador, programador, revisor web, privacidad y publicador) que yo configuré y dirigí. Yo decidí qué tenía que hacer la app, revisé cada paso y la probé.

> **Negocio ficticio.** Barbería Contrapelo, su dirección (Calle Inventada 12, Sevilla), el WhatsApp (34 600 000 000), los barberos, los clientes y todos los datos de ejemplo son inventados. Es un proyecto de demostración.

> **Sobre GitHub Pages:** esta app está hecha en PHP y usa MySQL, así que **GitHub Pages no puede ejecutarla** (solo sirve archivos estáticos). Para verla funcionar hay que correrla en local, por ejemplo con XAMPP (ver más abajo), o en un hosting con PHP y MySQL. Para enseñarla en internet he convertido sus pantallas en una [demo estática](https://dario4bsanroque-cell.github.io/barberia-demo/); para usarla de verdad hay que instalarla (abajo).

## Capturas

| Portada | Paso 3: día y hora | Confirmación |
|:--:|:--:|:--:|
| ![Portada en móvil](capturas/portada-movil.png) | ![Elegir día y hora en móvil](capturas/paso3-movil.png) | ![Confirmación de la cita en móvil](capturas/confirmacion-movil.png) |

| Agenda | Caja del día | Ficha de cliente |
|:--:|:--:|:--:|
| ![Agenda en móvil](capturas/agenda-movil.png) | ![Caja en móvil](capturas/caja-movil.png) | ![Ficha de cliente en móvil](capturas/ficha-movil.png) |

Escritorio:

| Portada | Agenda del panel |
|:--:|:--:|
| ![Portada en escritorio](capturas/portada-escritorio.png) | ![Agenda en escritorio](capturas/agenda-escritorio.png) |

En la carpeta `capturas/` hay más pantallas (pasos 1, 2 y 4, cancelar, login, semana, clientes, servicios y ajustes), en versión móvil y de escritorio.

## Qué hace

**Para el cliente**

- Reserva en 4 pasos: servicio, barbero (o «cualquiera»), día y hora, y datos. Solo se muestran horas libres reales.
- Sin solapes: dos personas no pueden coger la misma hora con el mismo barbero.
- Confirmación con código de cita y enlace propio para gestionarla.
- Aviso y recordatorio por WhatsApp (enlace `wa.me` con el texto ya escrito) y descarga `.ics` para el calendario.
- Cancelación con código y móvil, hasta 2 horas antes.
- Funciona también sin JavaScript; el JS solo mejora la experiencia.

**Para la barbería (panel)**

- Agenda diaria y semanal, con filtro por barbero y botones Hecha / No vino / Cancelar con «Deshacer».
- Recordatorio por WhatsApp al cliente desde la agenda.
- Caja del día: total cobrado, por servicio y por barbero.
- Clientes con buscador y fichas con notas e historial.
- Servicios (precio, duración, activar/desactivar) y ajustes: barberos, horario de apertura y días cerrados.
- Roles: **admin** (todo) y **barbero** (agenda, caja y clientes).

Mobile-first desde 360 px, en español, con foco visible, zonas táctiles de 48 px y respeto a `prefers-reduced-motion`. El diseño completo está en [`DISENO.md`](DISENO.md).

## Instalación en XAMPP

Requisitos: XAMPP con PHP 8 y MySQL/MariaDB.

1. Copia la carpeta del proyecto dentro de `C:\xampp\htdocs\` de forma que quede en `C:\xampp\htdocs\fabrica-webs\webs\barberia-citas\`.
2. Abre el Panel de control de XAMPP y arranca **Apache** y **MySQL**.
3. (Opcional) Si quieres cambiar algo (base de datos, datos del negocio, reglas de reserva), copia `inc/config.example.php` como `inc/config.php` y edítalo. Si no existe `inc/config.php`, la app usa los valores por defecto de XAMPP (`localhost`, usuario `root`, sin contraseña, base de datos `barberia_contrapelo`).
4. Ejecuta el instalador, que crea la base de datos, las tablas y los datos de ejemplo. Dos formas:
   - Desde el navegador: <http://localhost/fabrica-webs/webs/barberia-citas/instalar.php>
   - Desde la terminal:
     ```
     C:\xampp\php\php.exe instalar.php
     ```
5. **Borra `instalar.php`** cuando termine.
6. Abre la web: <http://localhost/fabrica-webs/webs/barberia-citas/>
7. El panel está en <http://localhost/fabrica-webs/webs/barberia-citas/panel/login.php>

### Credenciales de demo

| Usuario | Contraseña | Rol |
|---|---|---|
| `admin` | `demo1234` | admin |
| `marina` | `demo1234` | barbero |

> **Cámbialas** antes de poner esto en cualquier sitio accesible desde internet. Son solo para pruebas en local.

## Estructura de carpetas

```
barberia-citas/
├── index.php          Portada
├── reservar.php       Reserva en 4 pasos
├── cita.php           Confirmación y gestión (por token)
├── cancelar.php       Cancelación con código y móvil
├── ics.php            Descarga para el calendario
├── instalar.php       Instalador (borrar después de usarlo)
├── api/               Huecos libres en JSON (huecos.php)
├── panel/             Panel: login, agenda, cita, caja, clientes, servicios, ajustes
├── inc/               Lógica: config, db, auth, csrf, huecos, citas, helpers, plantillas
├── sql/               esquema.sql y datos-ejemplo.sql
├── assets/            css, js e imágenes
├── capturas/          Capturas de pantalla (móvil y escritorio)
└── DISENO.md          Plan de diseño
```

## Seguridad

- **CSRF:** token en todos los formularios POST, públicos y del panel.
- **PDO con consultas preparadas** (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `utf8mb4`) y salida escapada con `htmlspecialchars`.
- **Contraseñas** con `password_hash` / `password_verify`, con rehash automático si hace falta.
- **Límite de intentos:** 5 fallos por IP cada 15 minutos, en el login y al buscar una cita para cancelarla.
- **Sesión:** cookie `HttpOnly` y `SameSite=Lax`, regeneración del id al entrar y cierre por inactividad.
- **CSP** (Content-Security-Policy) y resto de cabeceras de seguridad.
- **Reserva sin solapes:** transacción con `SELECT ... FOR UPDATE` sobre los barberos candidatos y nueva comprobación del hueco antes de insertar.
- Códigos de cita con `random_int` y tokens con `random_bytes`.
- `inc/config.php` está en `.gitignore` para no subir credenciales por error.

## Hecho con

| Parte | Tecnología |
|---|---|
| Servidor | PHP 8 |
| Base de datos | MySQL / MariaDB (PDO) |
| Entorno local | XAMPP (Apache + MySQL) |
| Interfaz | HTML, CSS y JavaScript sin dependencias |
| Fuente | Tipografía del sistema (sin descargas externas) |

## Aviso

Proyecto de demostración con datos totalmente inventados. No representa a ningún negocio real.

Hecha con ayuda de Claude (IA de Anthropic).
