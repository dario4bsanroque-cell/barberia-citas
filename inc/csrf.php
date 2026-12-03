<?php
/*
 * Protección CSRF: un token por sesión que va en todos los formularios POST.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto para pegar dentro de cada <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_comprobar(): bool
{
    $enviado = $_POST['csrf'] ?? '';
    return is_string($enviado) && $enviado !== ''
        && !empty($_SESSION['csrf']) && hash_equals((string) $_SESSION['csrf'], $enviado);
}

/** Si el token no vale, avisa y vuelve a la página indicada (PRG). */
function csrf_o_volver(string $url): void
{
    if (!csrf_comprobar()) {
        flash('error', 'La página llevaba mucho rato abierta. Repite la acción.');
        redirigir($url);
    }
}
