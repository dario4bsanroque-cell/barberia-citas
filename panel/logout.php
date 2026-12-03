<?php
/*
 * Salir del panel (solo por POST con CSRF).
 */
require __DIR__ . '/../inc/arranque.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('agenda.php');
}
csrf_o_volver('agenda.php');
cerrar_sesion();
redirigir('login.php');
