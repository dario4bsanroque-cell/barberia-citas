<?php
/*
 * Horario, días cerrados y cálculo de huecos libres.
 * Se cargan las citas de todo el rango en UNA consulta y se cruzan en PHP.
 */

/** Horario semanal: [1..7 => [['10:00','14:00'], ['17:00','20:30']]] */
function horario_semana(): array
{
    static $horario = null;
    if ($horario === null) {
        $horario = array_fill(1, 7, []);
        $filas = db()->query('SELECT dia_semana, hora_inicio, hora_fin FROM horario ORDER BY dia_semana, hora_inicio');
        foreach ($filas as $f) {
            $dia = (int) $f['dia_semana'];
            if ($dia >= 1 && $dia <= 7) {
                $horario[$dia][] = [substr($f['hora_inicio'], 0, 5), substr($f['hora_fin'], 0, 5)];
            }
        }
    }
    return $horario;
}

/** Todos los días cerrados: ['2026-12-08' => 'Festivo', ...] */
function dias_cerrados(): array
{
    static $cerrados = null;
    if ($cerrados === null) {
        $cerrados = [];
        foreach (db()->query('SELECT fecha, motivo FROM dias_cerrados') as $f) {
            $cerrados[$f['fecha']] = (string) $f['motivo'];
        }
    }
    return $cerrados;
}

/** Franjas de una fecha concreta ([] = cerrado ese día). */
function franjas_del_dia(string $fecha): array
{
    if (isset(dias_cerrados()[$fecha])) {
        return [];
    }
    return horario_semana()[dia_semana($fecha)];
}

function dia_abierto(string $fecha): bool
{
    return franjas_del_dia($fecha) !== [];
}

/** ¿La fecha está entre hoy y hoy + DIAS_VISTA? */
function fecha_reservable($fecha): bool
{
    return fecha_valida($fecha) && $fecha >= hoy() && $fecha <= sumar_dias(hoy(), DIAS_VISTA);
}

/** Primer día abierto a partir de $desde (incluido), buscando hasta 60 días. */
function proximo_dia_abierto(string $desde): ?string
{
    for ($i = 0; $i <= 60; $i++) {
        $fecha = sumar_dias($desde, $i);
        if (dia_abierto($fecha)) {
            return $fecha;
        }
    }
    return null;
}

/** Servicios visibles en la web, indexados por id. */
function servicios_activos(): array
{
    $lista = [];
    foreach (db()->query('SELECT id, nombre, descripcion, duracion_min, precio_cent, destacado FROM servicios WHERE activo = 1 ORDER BY orden, id') as $s) {
        $lista[(int) $s['id']] = $s;
    }
    return $lista;
}

/** Barberos que aceptan citas (todos, o solo uno), indexados por id, con 'dias' como array. */
function barberos_reservables(int $barberoId = 0): array
{
    $sql = 'SELECT id, nombre, especialidad, dias_trabajo, orden FROM barberos WHERE activo = 1';
    $datos = [];
    if ($barberoId > 0) {
        $sql .= ' AND id = ?';
        $datos[] = $barberoId;
    }
    $st = db()->prepare($sql . ' ORDER BY orden, id');
    $st->execute($datos);
    $lista = [];
    foreach ($st as $b) {
        $b['dias'] = array_map('intval', explode(',', (string) $b['dias_trabajo']));
        $lista[(int) $b['id']] = $b;
    }
    return $lista;
}

/** ¿Algún tramo ocupado [inicio, fin] (timestamps) pisa el intervalo nuevo? */
function solapa(array $ocupados, int $inicio, int $fin): bool
{
    foreach ($ocupados as [$oIni, $oFin]) {
        if ($oIni < $fin && $oFin > $inicio) {
            return true;
        }
    }
    return false;
}

/**
 * Huecos libres de cada día entre $desde y $hasta.
 * Devuelve [fecha => ['estado' => 'libre'|'lleno'|'cerrado'|'no_trabaja',
 *                     'manana' => ['10:00', ...], 'tarde' => [...], 'libres' => [hora => [ids]]]]
 */
function huecos_rango(int $duracion, int $barberoId, string $desde, string $hasta): array
{
    $barberos = barberos_reservables($barberoId);
    $horario = horario_semana();
    $cerrados = dias_cerrados();

    // Una sola consulta con todas las citas que ocupan hueco en el rango
    $ocupado = [];
    if ($barberos) {
        $ids = array_keys($barberos);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT barbero_id, inicio, fin FROM citas
                             WHERE estado IN ('pendiente','hecha') AND barbero_id IN ($marcas)
                               AND inicio < ? AND fin > ?");
        $st->execute(array_merge($ids, [sumar_dias($hasta, 1) . ' 00:00:00', $desde . ' 00:00:00']));
        foreach ($st as $c) {
            $ocupado[(int) $c['barbero_id']][] = [strtotime($c['inicio']), strtotime($c['fin'])];
        }
    }

    $limite = time() + ANTELACION_MIN * 60;   // nada antes de ahora + 30 min
    $hoy = hoy();
    $maximo = sumar_dias($hoy, DIAS_VISTA);   // nada más allá de 30 días
    $resultado = [];

    for ($fecha = $desde; $fecha <= $hasta; $fecha = sumar_dias($fecha, 1)) {
        $dia = ['estado' => 'cerrado', 'manana' => [], 'tarde' => [], 'libres' => []];
        $n = dia_semana($fecha);
        $franjas = isset($cerrados[$fecha]) ? [] : $horario[$n];
        $candidatos = array_filter($barberos, function ($b) use ($n) {
            return in_array($n, $b['dias'], true);
        });

        if ($franjas && !$candidatos) {
            $dia['estado'] = 'no_trabaja';
        } elseif ($franjas && $fecha >= $hoy && $fecha <= $maximo) {
            $dia['estado'] = 'lleno';
            foreach ($franjas as [$ini, $fin]) {
                $grupo = a_minutos($ini) < 14 * 60 ? 'manana' : 'tarde';
                // Un servicio no puede pasar del cierre de la franja
                for ($m = a_minutos($ini); $m + $duracion <= a_minutos($fin); $m += PASO_MIN) {
                    $hora = a_hora($m);
                    $tIni = strtotime($fecha . ' ' . $hora . ':00');
                    if ($tIni < $limite) {
                        continue;
                    }
                    $tFin = $tIni + $duracion * 60;
                    $libres = [];
                    foreach ($candidatos as $id => $b) {
                        if (!solapa($ocupado[$id] ?? [], $tIni, $tFin)) {
                            $libres[] = $id;
                        }
                    }
                    if ($libres) {
                        $dia[$grupo][] = $hora;
                        $dia['libres'][$hora] = $libres;
                    }
                }
            }
            if ($dia['manana'] || $dia['tarde']) {
                $dia['estado'] = 'libre';
            }
        }
        $resultado[$fecha] = $dia;
    }
    return $resultado;
}

/** Primer día con huecos después de $fecha dentro del rango calculado. */
function siguiente_libre(array $rango, string $fecha): ?string
{
    foreach ($rango as $f => $dia) {
        if ($f > $fecha && $dia['estado'] === 'libre') {
            return $f;
        }
    }
    return null;
}

/** «jueves 4» */
function dia_y_numero(string $fecha): string
{
    return DIAS_LARGOS[dia_semana($fecha)] . ' ' . (int) substr($fecha, 8, 2);
}

/**
 * Mensaje cuando un día no tiene huecos, y el texto del botón al siguiente día libre.
 * Devuelve ['texto' => ..., 'boton' => ...|null]
 */
function mensaje_dia(string $estado, ?string $siguiente, string $nombreBarbero): array
{
    $prueba = $siguiente ? ' Prueba el ' . dia_y_numero($siguiente) . '.' : '';
    $boton = $siguiente ? 'Ver el ' . dia_y_numero($siguiente) : null;
    switch ($estado) {
        case 'lleno':
            return ['texto' => 'Ese día ya está lleno.' . $prueba, 'boton' => $boton];
        case 'no_trabaja':
            return ['texto' => $nombreBarbero . ' no trabaja ese día.' . $prueba, 'boton' => $boton];
        default:
            return ['texto' => 'Ese día está cerrado.' . $prueba, 'boton' => $boton];
    }
}

/** Huecos de un solo día. */
function huecos_del_dia(int $duracion, int $barberoId, string $fecha): array
{
    return huecos_rango($duracion, $barberoId, $fecha, $fecha)[$fecha];
}

/**
 * Comprueba en servidor que una hora encaja en el horario (sin mirar citas):
 * fecha dentro de plazo, día abierto, dentro de una franja, múltiplo de PASO_MIN
 * y con la antelación mínima.
 */
function hora_en_horario(string $fecha, string $hora, int $duracion): bool
{
    if (!fecha_reservable($fecha) || !hora_valida($hora)) {
        return false;
    }
    if (strtotime($fecha . ' ' . $hora . ':00') < time() + ANTELACION_MIN * 60) {
        return false;
    }
    $minuto = a_minutos($hora);
    foreach (franjas_del_dia($fecha) as [$ini, $fin]) {
        $mIni = a_minutos($ini);
        if ($minuto >= $mIni && $minuto + $duracion <= a_minutos($fin) && ($minuto - $mIni) % PASO_MIN === 0) {
            return true;
        }
    }
    return false;
}

/** Texto de horario para la portada: grupos de días seguidos con las mismas franjas. */
function resumen_horario(): array
{
    $horario = horario_semana();
    $grupos = [];
    $cerrados = [];
    $ultimo = null;
    for ($d = 1; $d <= 7; $d++) {
        if (!$horario[$d]) {
            $cerrados[] = $d;
            $ultimo = null;
            continue;
        }
        $clave = json_encode($horario[$d]);
        if ($ultimo !== null && $grupos[$ultimo]['clave'] === $clave) {
            $grupos[$ultimo]['dias'][] = $d;
        } else {
            $grupos[] = ['clave' => $clave, 'dias' => [$d], 'franjas' => $horario[$d]];
            $ultimo = count($grupos) - 1;
        }
    }
    $lineas = [];
    foreach ($grupos as $g) {
        $horas = array_map(function ($f) {
            return hora_bonita($f[0]) . '–' . hora_bonita($f[1]);
        }, $g['franjas']);
        $lineas[] = ['dias' => nombre_grupo_dias($g['dias']), 'horas' => implode(' · ', $horas)];
    }
    $textoCerrados = '';
    if ($cerrados) {
        $nombres = array_map(function ($d) {
            return DIAS_LARGOS[$d];
        }, $cerrados);
        $ultimoNombre = array_pop($nombres);
        $textoCerrados = mayuscula_inicial($nombres ? implode(', ', $nombres) . ' y ' . $ultimoNombre : $ultimoNombre);
    }
    return ['abiertos' => $lineas, 'cerrados' => $textoCerrados];
}

/** «Sábado», «Martes y miércoles», «Martes a viernes» */
function nombre_grupo_dias(array $dias): string
{
    $primero = mayuscula_inicial(DIAS_LARGOS[$dias[0]]);
    $total = count($dias);
    if ($total === 1) {
        return $primero;
    }
    if ($total === 2) {
        return $primero . ' y ' . DIAS_LARGOS[$dias[1]];
    }
    return $primero . ' a ' . DIAS_LARGOS[$dias[$total - 1]];
}

/** Línea «Hoy: abierto hasta las 20:30» o «Hoy cerramos. Abrimos el martes a las 10:00.» */
function estado_hoy(): array
{
    $hoy = hoy();
    $ahora = date('H:i');
    $franjas = franjas_del_dia($hoy);
    foreach ($franjas as $i => [$ini, $fin]) {
        if ($ahora >= $ini && $ahora < $fin) {
            return ['abierto' => true, 'texto' => 'Hoy: abierto hasta las ' . hora_bonita($fin)];
        }
        if ($ahora < $ini) {
            $texto = $i === 0 ? 'Hoy abrimos a las ' : 'Hoy volvemos a abrir a las ';
            return ['abierto' => false, 'texto' => $texto . hora_bonita($ini) . '.'];
        }
    }
    for ($i = 1; $i <= 30; $i++) {
        $fecha = sumar_dias($hoy, $i);
        $fr = franjas_del_dia($fecha);
        if ($fr) {
            $cuando = $i === 1 ? 'mañana' : 'el ' . DIAS_LARGOS[dia_semana($fecha)];
            return ['abierto' => false, 'texto' => 'Hoy cerramos. Abrimos ' . $cuando . ' a las ' . hora_bonita($fr[0][0]) . '.'];
        }
    }
    return ['abierto' => false, 'texto' => 'Hoy cerramos.'];
}
