<?php
/*
 * Descarga de la cita en formato .ics (calendario) por token.
 */
require __DIR__ . '/inc/arranque.php';

$cita = cita_por_token(param_texto($_GET, 't'));
if ($cita === null || $cita['estado'] === 'cancelada') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No encontramos esa cita.';
    exit;
}

/** Escapa texto para iCalendar (RFC 5545). */
function ics_texto(string $texto): string
{
    return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\\;', '\\,', '\\n', '\\n'], $texto);
}

// Horas en UTC: así no hace falta describir la zona horaria
$utc = function (string $fechaHora): string {
    return gmdate('Ymd\THis\Z', strtotime($fechaHora));
};

$lineas = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//Barberia Contrapelo//Citas//ES',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:' . $cita['token'] . '@contrapelo',
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $utc($cita['inicio']),
    'DTEND:' . $utc($cita['fin']),
    'SUMMARY:' . ics_texto($cita['servicio'] . ' en ' . NOMBRE_NEGOCIO),
    'LOCATION:' . ics_texto(DIRECCION),
    'DESCRIPTION:' . ics_texto('Con ' . $cita['barbero'] . '. Código: ' . $cita['codigo']
        . '. Para cancelar: ' . base_url() . '/cita.php?t=' . $cita['token']),
    'END:VEVENT',
    'END:VCALENDAR',
];

sin_cache();
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="cita-contrapelo.ics"');
echo implode("\r\n", $lineas) . "\r\n";
