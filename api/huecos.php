<?php
/*
 * API de huecos libres (la usa app.js en el paso 3).
 * GET servicio, barbero (0 = cualquiera), fecha -> JSON
 * {fecha, etiqueta, mes, estado, manana: [], tarde: [], mensaje, boton, siguiente}
 */
require __DIR__ . '/../inc/arranque.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$servicios = servicios_activos();
$servicio = $servicios[param_int($_GET, 'servicio', 0)] ?? null;
$barberoId = param_int($_GET, 'barbero', -1);
$fecha = param_texto($_GET, 'fecha');

$barberos = barberos_reservables();
if ($servicio === null || !($barberoId === 0 || isset($barberos[$barberoId])) || !fecha_reservable($fecha)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parámetros no válidos'], JSON_UNESCAPED_UNICODE);
    exit;
}

$desde = hoy();
$rango = huecos_rango((int) $servicio['duracion_min'], $barberoId, $desde, sumar_dias($desde, DIAS_VISTA));
$dia = $rango[$fecha];
$siguiente = siguiente_libre($rango, $fecha);
$nombreBarbero = $barberoId > 0 ? $barberos[$barberoId]['nombre'] : 'Cualquiera';
$mensaje = mensaje_dia($dia['estado'], $siguiente, $nombreBarbero);

echo json_encode([
    'fecha'     => $fecha,
    'etiqueta'  => dia_y_numero($fecha),
    'mes'       => mes_anio($fecha),
    'estado'    => $dia['estado'],
    'manana'    => $dia['manana'],
    'tarde'     => $dia['tarde'],
    'mensaje'   => $dia['estado'] === 'libre' ? null : $mensaje['texto'],
    'boton'     => $dia['estado'] === 'libre' ? null : $mensaje['boton'],
    'siguiente' => $siguiente,
], JSON_UNESCAPED_UNICODE);
