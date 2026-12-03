<?php
/*
 * Funciones de ayuda: escapar, fechas en español, dinero, teléfonos, WhatsApp, códigos...
 * Las fechas usan arrays propios (no dependemos de setlocale ni de intl).
 */

const DIAS_LARGOS  = [1 => 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
const DIAS_CORTOS  = [1 => 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'];
const DIAS_INICIAL = [1 => 'L', 'M', 'X', 'J', 'V', 'S', 'D'];
const MESES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
    'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const MESES_CORTOS = [1 => 'ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.',
    'ago.', 'sept.', 'oct.', 'nov.', 'dic.'];

/** Escapa cualquier valor para HTML. Se usa en TODA salida. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------- Parámetros

/** Texto de un array de entrada ($_GET/$_POST) limpio de caracteres de control. */
function param_texto(array $origen, string $clave): string
{
    $valor = $origen[$clave] ?? '';
    if (!is_string($valor)) {
        return '';
    }
    // Con /u, un texto que no sea UTF-8 válido devuelve null y se descarta
    $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor);
    return trim((string) $valor);
}

/** Entero positivo de la entrada, o el valor por defecto si no lo es. */
function param_int(array $origen, string $clave, ?int $defecto = null): ?int
{
    $valor = $origen[$clave] ?? null;
    if (is_string($valor) && preg_match('/^\d{1,9}$/', $valor)) {
        return (int) $valor;
    }
    return $defecto;
}

/** Número de caracteres (no de bytes) de un texto UTF-8. */
function longitud(string $texto): int
{
    return (int) preg_match_all('/./us', $texto);
}

function mayus(string $texto): string
{
    return function_exists('mb_strtoupper') ? mb_strtoupper($texto, 'UTF-8') : strtoupper($texto);
}

/** Primera letra en mayúscula (nuestros días y meses empiezan por letra ASCII). */
function mayuscula_inicial(string $texto): string
{
    return ucfirst($texto);
}

// ---------------------------------------------------------------- Fechas y horas

function hoy(): string
{
    return date('Y-m-d');
}

function ahora_sql(): string
{
    return date('Y-m-d H:i:s');
}

function fecha_valida($fecha): bool
{
    if (!is_string($fecha) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

function hora_valida($hora): bool
{
    return is_string($hora) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1;
}

/** Día de la semana ISO: 1 = lunes ... 7 = domingo. */
function dia_semana(string $fecha): int
{
    return (int) date('N', strtotime($fecha . ' 12:00:00'));
}

function sumar_dias(string $fecha, int $dias): string
{
    $signo = $dias >= 0 ? '+' : '';
    return date('Y-m-d', strtotime($fecha . ' 12:00:00 ' . $signo . $dias . ' days'));
}

/** «viernes 5 de diciembre» */
function fecha_larga(string $fecha): string
{
    $t = strtotime($fecha . ' 12:00:00');
    return DIAS_LARGOS[(int) date('N', $t)] . ' ' . date('j', $t) . ' de ' . MESES[(int) date('n', $t)];
}

/** «5 dic.» o «5 dic. 2026» */
function fecha_corta(string $fecha, bool $conAnio = false): string
{
    $t = strtotime(substr($fecha, 0, 10) . ' 12:00:00');
    $texto = date('j', $t) . ' ' . MESES_CORTOS[(int) date('n', $t)];
    return $conAnio ? $texto . ' ' . date('Y', $t) : $texto;
}

/** «Viernes 5 de dic.» (cabecera de agenda y caja) */
function fecha_agenda(string $fecha): string
{
    $t = strtotime($fecha . ' 12:00:00');
    return mayuscula_inicial(DIAS_LARGOS[(int) date('N', $t)]) . ' ' . date('j', $t) . ' de ' . MESES_CORTOS[(int) date('n', $t)];
}

/** «Diciembre 2026» */
function mes_anio(string $fecha): string
{
    $t = strtotime($fecha . ' 12:00:00');
    return mayuscula_inicial(MESES[(int) date('n', $t)]) . ' ' . date('Y', $t);
}

/** '2026-12-05 17:15:00' -> '17:15' */
function hora_de(string $fechaHora): string
{
    return substr($fechaHora, 11, 5);
}

/** '09:30' -> '9:30' */
function hora_bonita(string $hora): string
{
    return (int) substr($hora, 0, 2) . ':' . substr($hora, 3, 2);
}

function a_minutos(string $hora): int
{
    return (int) substr($hora, 0, 2) * 60 + (int) substr($hora, 3, 2);
}

function a_hora(int $minutos): string
{
    return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
}

// ---------------------------------------------------------------- Dinero

/** 1600 -> «16 €», 1650 -> «16,50 €» */
function dinero($cent): string
{
    $cent = (int) $cent;
    $decimales = $cent % 100 === 0 ? 0 : 2;
    return number_format($cent / 100, $decimales, ',', '.') . "\u{00A0}€";
}

/** «14,50», «14.5» o «14» -> céntimos. null si no es un precio válido. */
function precio_a_cent(string $texto): ?int
{
    $texto = str_replace(['€', ' ', "\u{00A0}"], '', trim($texto));
    if (!preg_match('/^(\d{1,4})(?:[.,](\d{1,2}))?$/', $texto, $m)) {
        return null;
    }
    $decimales = isset($m[2]) && $m[2] !== '' ? (int) str_pad($m[2], 2, '0') : 0;
    return (int) $m[1] * 100 + $decimales;
}

/** Céntimos -> «16,00» para rellenar un campo. */
function cent_a_campo(int $cent): string
{
    return number_format($cent / 100, 2, ',', '');
}

// ---------------------------------------------------------------- Teléfono y WhatsApp

/**
 * Deja solo dígitos y añade 34 a los móviles/fijos españoles de 9 cifras.
 * Devuelve '' si no es un número válido.
 */
function tel_normalizar(string $texto): string
{
    $digitos = preg_replace('/\D/', '', $texto);
    if (preg_match('/^[6789]\d{8}$/', $digitos)) {
        return '34' . $digitos;
    }
    if (preg_match('/^34[6789]\d{8}$/', $digitos)) {
        return $digitos;
    }
    return '';
}

/** '34600000001' -> '600 000 001' */
function tel_mostrar(string $telefono): string
{
    $n = (strlen($telefono) === 11 && strncmp($telefono, '34', 2) === 0) ? substr($telefono, 2) : $telefono;
    if (strlen($n) === 9) {
        return substr($n, 0, 3) . ' ' . substr($n, 3, 3) . ' ' . substr($n, 6);
    }
    return $n;
}

/** Enlace wa.me. Sin número: WhatsApp deja elegir a quién (o a uno mismo). */
function wa_link(string $numero, string $texto): string
{
    return 'https://wa.me/' . preg_replace('/\D/', '', $numero) . '?text=' . rawurlencode($texto);
}

// ---------------------------------------------------------------- Códigos

/** 6 caracteres sin letras ni números que se confundan (sin 0/O ni 1/I/L). */
function codigo_cita(): string
{
    $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $codigo = '';
    for ($i = 0; $i < 6; $i++) {
        $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    }
    return $codigo;
}

function token_cita(): string
{
    return bin2hex(random_bytes(16));
}

// ---------------------------------------------------------------- Navegación

function redirigir(string $url, int $codigo = 303): void
{
    header('Location: ' . $url, true, $codigo);
    exit;
}

/** URL absoluta de la app (para textos de WhatsApp y el .ics). */
function base_url(): string
{
    if (BASE_URL !== '') {
        return rtrim(BASE_URL, '/');
    }
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    return $esquema . '://' . $host . RUTA_BASE;
}

/** URL de un paso del asistente de reserva. */
function url_reserva(int $paso, array $datos = []): string
{
    return 'reservar.php?' . http_build_query(['paso' => $paso] + $datos);
}

function ip_cliente(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Pide al navegador y a los proxies que no guarden la página (enlaces con token, panel). */
function sin_cache(): void
{
    header('Cache-Control: no-store, private');
}

// ---------------------------------------------------------------- Piezas de HTML

/** Icono del sprite SVG (siempre decorativo: lleva texto al lado). */
function icono(string $nombre, string $clase = ''): string
{
    return '<svg class="icono ' . e($clase) . '" aria-hidden="true" focusable="false" width="24" height="24"><use href="#i-' . e($nombre) . '"></use></svg>';
}

/** Inicial del nombre en un círculo (nunca foto). */
function monograma(string $nombre): string
{
    $inicial = preg_match('/[\p{L}\p{N}]/u', $nombre, $m) ? mayus($m[0]) : '·';
    return '<span class="monograma" aria-hidden="true">' . e($inicial) . '</span>';
}

/** Estado vacío: tijera decorativa, frase útil y una acción. */
function vacio(string $texto, ?string $url = null, ?string $boton = null): string
{
    $html = '<div class="vacio"><img src="' . e(RAIZ . 'assets/img/tijera.svg') . '" alt="" width="64" height="64">'
        . '<p>' . e($texto) . '</p>';
    if ($url !== null && $boton !== null) {
        $html .= '<a class="btn btn--secundario btn--auto" href="' . e($url) . '">' . e($boton) . '</a>';
    }
    return $html . '</div>';
}

/** Chip de estado de una cita (texto + punto, nunca solo color). */
function chip_estado(string $estado, ?string $canceladaPor = null, bool $sinMarcar = false): string
{
    $textos = ['pendiente' => 'Pendiente', 'hecha' => 'Hecha', 'no_presentado' => 'No vino', 'cancelada' => 'Cancelada'];
    $texto = $textos[$estado] ?? $estado;
    if ($estado === 'cancelada' && $canceladaPor === 'cliente') {
        $texto = 'Cancelada por el cliente';
    }
    if ($estado === 'pendiente' && $sinMarcar) {
        $texto = 'Sin marcar';
    }
    return '<span class="estado estado--' . e($estado) . ($sinMarcar ? ' estado--sin-marcar' : '') . '">' . e($texto) . '</span>';
}

/** Primer nombre para los mensajes («Javi Ejemplo» -> «Javi»). */
function primer_nombre(string $nombre): string
{
    $partes = preg_split('/\s+/u', trim($nombre));
    return $partes[0] ?? $nombre;
}
