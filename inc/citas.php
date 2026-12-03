<?php
/*
 * Crear citas sin solapes (transacción + FOR UPDATE) y cambiar su estado.
 */

/**
 * Reserva una cita.
 * Devuelve ['ok' => true, 'token' => ...] o ['ok' => false, 'motivo' => 'ocupada'|'error'].
 */
function crear_cita(array $servicio, int $barberoId, string $fecha, string $hora,
                    string $nombre, string $telefono, string $nota): array
{
    $pdo = db();
    $duracion = (int) $servicio['duracion_min'];
    $inicio = $fecha . ' ' . $hora . ':00';
    $fin = date('Y-m-d H:i:s', strtotime($inicio) + $duracion * 60);
    $diaSemana = dia_semana($fecha);
    $ahora = ahora_sql();

    // Validación de horario en servidor (franja, paso de 15 min, antelación, días cerrados)
    if (!hora_en_horario($fecha, $hora, $duracion)) {
        return ['ok' => false, 'motivo' => 'ocupada'];
    }

    try {
        $pdo->beginTransaction();

        // 1. Bloqueamos a los barberos candidatos (ordenados por id para no cruzar bloqueos)
        $sql = 'SELECT id, orden, dias_trabajo FROM barberos WHERE activo = 1';
        $datos = [];
        if ($barberoId > 0) {
            $sql .= ' AND id = ?';
            $datos[] = $barberoId;
        }
        $st = $pdo->prepare($sql . ' ORDER BY id FOR UPDATE');
        $st->execute($datos);
        $candidatos = [];
        foreach ($st as $b) {
            $dias = array_map('intval', explode(',', (string) $b['dias_trabajo']));
            if (in_array($diaSemana, $dias, true)) {
                $candidatos[(int) $b['id']] = (int) $b['orden'];
            }
        }

        // 2. Volvemos a comprobar el solape con lectura bloqueante (ve lo último confirmado)
        $stSolape = $pdo->prepare("SELECT id FROM citas
                                   WHERE barbero_id = ? AND estado IN ('pendiente','hecha')
                                     AND inicio < ? AND fin > ? LIMIT 1 FOR UPDATE");
        $libres = [];
        foreach ($candidatos as $id => $orden) {
            $stSolape->execute([$id, $fin, $inicio]);
            if ($stSolape->fetchColumn() === false) {
                $libres[$id] = $orden;
            }
            $stSolape->closeCursor();
        }
        if (!$libres) {
            $pdo->rollBack();
            return ['ok' => false, 'motivo' => 'ocupada'];
        }

        // 3. Con «cualquiera»: el que tenga menos citas ese día; si empatan, el de menor orden
        $elegido = array_key_first($libres);
        if (count($libres) > 1) {
            $ids = array_keys($libres);
            $marcas = implode(',', array_fill(0, count($ids), '?'));
            $stCarga = $pdo->prepare("SELECT barbero_id, COUNT(*) AS n FROM citas
                                      WHERE estado IN ('pendiente','hecha') AND barbero_id IN ($marcas)
                                        AND inicio >= ? AND inicio < ? GROUP BY barbero_id");
            $stCarga->execute(array_merge($ids, [$fecha . ' 00:00:00', sumar_dias($fecha, 1) . ' 00:00:00']));
            $carga = [];
            foreach ($stCarga as $f) {
                $carga[(int) $f['barbero_id']] = (int) $f['n'];
            }
            usort($ids, function ($a, $b) use ($carga, $libres) {
                return [$carga[$a] ?? 0, $libres[$a], $a] <=> [$carga[$b] ?? 0, $libres[$b], $b];
            });
            $elegido = $ids[0];
        }

        // 4. Cliente por teléfono normalizado (el nombre solo se rellena si estaba vacío)
        $stCliente = $pdo->prepare("INSERT INTO clientes (nombre, telefono, creado_en) VALUES (?, ?, ?)
                                    ON DUPLICATE KEY UPDATE nombre = IF(nombre = '', VALUES(nombre), nombre),
                                                            id = LAST_INSERT_ID(id)");
        $stCliente->execute([$nombre, $telefono, $ahora]);
        $clienteId = (int) $pdo->lastInsertId();

        // 5. Código único (reintento si choca) y token
        $stCodigo = $pdo->prepare('SELECT 1 FROM citas WHERE codigo = ?');
        $intentos = 0;
        do {
            $codigo = codigo_cita();
            $stCodigo->execute([$codigo]);
            $existe = $stCodigo->fetchColumn() !== false;
            $stCodigo->closeCursor();
        } while ($existe && ++$intentos < 20);
        $token = token_cita();

        $stCita = $pdo->prepare('INSERT INTO citas
            (cliente_id, barbero_id, servicio_id, inicio, fin, duracion_min, precio_cent, estado,
             nota_cliente, codigo, token, creado_en, actualizado_en)
            VALUES (?, ?, ?, ?, ?, ?, ?, \'pendiente\', ?, ?, ?, ?, ?)');
        $stCita->execute([
            $clienteId, $elegido, (int) $servicio['id'], $inicio, $fin, $duracion,
            (int) $servicio['precio_cent'], $nota === '' ? null : $nota, $codigo, $token, $ahora, $ahora,
        ]);

        // 6. Confirmamos
        $pdo->commit();
        return ['ok' => true, 'token' => $token];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Contrapelo, crear_cita: ' . $ex->getMessage());
        return ['ok' => false, 'motivo' => 'error'];
    }
}

/** Cita completa por token (para cita.php, cancelar.php e ics.php). */
function cita_por_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    $st = db()->prepare('SELECT c.*, cl.nombre AS cliente, cl.telefono, s.nombre AS servicio, b.nombre AS barbero
                         FROM citas c
                         JOIN clientes cl ON cl.id = c.cliente_id
                         JOIN servicios s ON s.id = c.servicio_id
                         JOIN barberos b ON b.id = c.barbero_id
                         WHERE c.token = ?');
    $st->execute([$token]);
    return $st->fetch() ?: null;
}

/**
 * Cambia el estado de una cita. Al volver a «pendiente» desde «cancelada» comprueba
 * que el hueco siga libre. Devuelve true si se ha cambiado.
 */
function cambiar_estado(int $id, string $estado, ?string $canceladaPor = null): bool
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, barbero_id, inicio, fin, estado FROM citas WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $cita = $st->fetch();
        if (!$cita) {
            $pdo->rollBack();
            return false;
        }
        $vuelveAOcupar = in_array($estado, ['pendiente', 'hecha'], true)
            && in_array($cita['estado'], ['cancelada', 'no_presentado'], true);
        if ($vuelveAOcupar) {
            $pdo->prepare('SELECT id FROM barberos WHERE id = ? FOR UPDATE')->execute([$cita['barbero_id']]);
            $stSolape = $pdo->prepare("SELECT id FROM citas WHERE barbero_id = ? AND id <> ?
                                         AND estado IN ('pendiente','hecha') AND inicio < ? AND fin > ? LIMIT 1 FOR UPDATE");
            $stSolape->execute([$cita['barbero_id'], $id, $cita['fin'], $cita['inicio']]);
            if ($stSolape->fetchColumn() !== false) {
                $pdo->rollBack();
                return false;
            }
        }
        $pdo->prepare('UPDATE citas SET estado = ?, cancelada_por = ?, actualizado_en = ? WHERE id = ?')
            ->execute([$estado, $estado === 'cancelada' ? $canceladaPor : null, ahora_sql(), $id]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Contrapelo, cambiar_estado: ' . $ex->getMessage());
        return false;
    }
}

/** Textos de WhatsApp de una cita (array con claves de cita_por_token o de la agenda). */
function texto_wa_barberia(array $c): string
{
    return 'Hola, ' . NOMBRE_CORTO . '. He reservado ' . $c['servicio'] . ' el ' . fecha_larga(substr($c['inicio'], 0, 10))
        . ' a las ' . hora_de($c['inicio']) . ' con ' . $c['barbero'] . '. A nombre de ' . primer_nombre($c['cliente'])
        . '. Código: ' . $c['codigo'] . '.';
}

function texto_wa_mio(array $c): string
{
    return 'Mi cita en ' . NOMBRE_NEGOCIO . ': ' . $c['servicio'] . ', ' . fecha_larga(substr($c['inicio'], 0, 10))
        . ' a las ' . hora_de($c['inicio']) . ' con ' . $c['barbero'] . '. ' . DIRECCION
        . '. Para cancelar: ' . base_url() . '/cita.php?t=' . $c['token'];
}

function texto_wa_recordatorio(array $c): string
{
    return 'Hola, ' . primer_nombre($c['cliente']) . '. Te recordamos tu cita en ' . NOMBRE_NEGOCIO . ': '
        . $c['servicio'] . ' el ' . fecha_larga(substr($c['inicio'], 0, 10)) . ' a las ' . hora_de($c['inicio'])
        . ' con ' . $c['barbero'] . '. Si no puedes venir, cancélala aquí: ' . base_url() . '/cita.php?t=' . $c['token']
        . ' ¡Hasta luego!';
}
