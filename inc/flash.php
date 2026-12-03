<?php
/*
 * Mensajes flash en sesión (POST -> redirección -> GET). Se pintan como toasts.
 */

/**
 * @param string     $tipo     'ok' o 'error'
 * @param array|null $deshacer ['id' => cita, 'volver' => url] para el botón «Deshacer»
 */
function flash(string $tipo, string $texto, ?array $deshacer = null): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'texto' => $texto, 'deshacer' => $deshacer];
}

/** Devuelve los mensajes pendientes y los borra. */
function flash_sacar(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($mensajes) ? $mensajes : [];
}
