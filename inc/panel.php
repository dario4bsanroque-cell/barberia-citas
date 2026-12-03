<?php
/*
 * Piezas comunes del panel: URL de vuelta segura y botones de estado de una cita.
 */

/** Solo dejamos volver a páginas del propio panel (evita redirecciones abiertas). */
function volver_seguro(string $url, string $defecto = 'agenda.php'): string
{
    if (preg_match('/^[a-z\-]+\.php(\?[A-Za-z0-9_\-=&%.:+]*)?(#[a-z0-9\-]+)?$/', $url)) {
        return $url;
    }
    return $defecto;
}

/** Formulario de un solo botón que cambia el estado de una cita. */
function form_estado(int $id, string $estado, string $texto, string $clase, string $volver): string
{
    return '<form method="post" action="cita-estado.php">' . csrf_campo()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="estado" value="' . e($estado) . '">'
        . '<input type="hidden" name="volver" value="' . e($volver) . '">'
        . '<button type="submit" class="btn btn--pequeno ' . e($clase) . '" data-ocupado="Guardando…">' . e($texto) . '</button>'
        . '</form>';
}

/**
 * Acciones de una cita: Hecha / No vino / ⋯ (Cancelar, Recordar, Ver ficha).
 * $c necesita: id, estado, inicio, cliente, cliente_id, telefono, servicio, barbero, token
 */
function acciones_cita(array $c, string $volver): string
{
    $id = (int) $c['id'];
    $futura = strtotime($c['inicio']) > time();
    $html = '<div class="acciones">';
    if ($c['estado'] === 'pendiente') {
        $html .= form_estado($id, 'hecha', 'Hecha', 'btn--principal', $volver);
        $html .= form_estado($id, 'no_presentado', 'No vino', 'btn--secundario', $volver);
    }
    $html .= '<details class="mas"><summary class="btn btn--pequeno btn--secundario" aria-label="Más acciones para la cita de '
        . e($c['cliente']) . '">' . icono('mas') . '</summary><div class="mas__menu">';
    if ($c['estado'] === 'pendiente') {
        $html .= form_estado($id, 'cancelada', 'Cancelar', 'btn--peligro', $volver);
    } else {
        $html .= form_estado($id, 'pendiente', 'Volver a pendiente', 'btn--secundario', $volver);
    }
    if ($c['estado'] === 'pendiente' && !$futura) {
        // pasada y sin marcar: el recordatorio ya no tiene sentido
    } elseif ($c['estado'] === 'pendiente') {
        $html .= '<a class="btn btn--pequeno btn--wa" target="_blank" rel="noopener" href="'
            . e(wa_link($c['telefono'], texto_wa_recordatorio($c))) . '">' . icono('wa')
            . 'Recordar por WhatsApp<span class="sr"> (se abre WhatsApp)</span></a>';
    }
    $html .= '<a class="btn btn--pequeno btn--fantasma" href="cliente.php?id=' . (int) $c['cliente_id'] . '">Ver ficha</a>';
    $html .= '</div></details></div>';
    return $html;
}
