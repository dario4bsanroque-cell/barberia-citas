<?php
/*
 * POST: cambia el estado de una cita (hecha / no_presentado / cancelada / pendiente = deshacer).
 * Responde con un toast (flash) y vuelve a la página de origen.
 */
require __DIR__ . '/../inc/arranque.php';
$usuario = requiere_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('agenda.php');
}
$volver = volver_seguro(param_texto($_POST, 'volver'));
csrf_o_volver($volver);

$id = param_int($_POST, 'id', 0);
$estado = param_texto($_POST, 'estado');
if (!in_array($estado, ['hecha', 'no_presentado', 'cancelada', 'pendiente'], true)) {
    redirigir($volver);
}

$st = db()->prepare('SELECT c.id, c.estado, cl.nombre FROM citas c JOIN clientes cl ON cl.id = c.cliente_id WHERE c.id = ?');
$st->execute([$id]);
$cita = $st->fetch();
if (!$cita) {
    flash('error', 'No encontramos esa cita.');
    redirigir($volver);
}

if (!cambiar_estado($id, $estado, $estado === 'cancelada' ? 'barberia' : null)) {
    flash('error', 'Ese hueco ya lo ocupa otra cita, así que no se puede volver a pendiente.');
    redirigir($volver);
}

$nombre = primer_nombre($cita['nombre']);
$textos = [
    'hecha'         => 'Cita de ' . $nombre . ' marcada como hecha.',
    'no_presentado' => $nombre . ' no vino. Queda en su ficha.',
    'cancelada'     => 'Cita de ' . $nombre . ' cancelada. El hueco queda libre.',
    'pendiente'     => 'Vuelve a estar pendiente.',
];
$deshacer = $estado !== 'pendiente' ? ['id' => $id, 'volver' => $volver] : null;
flash('ok', $textos[$estado], $deshacer);
redirigir($volver);
