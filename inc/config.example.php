<?php
/*
 * Configuración de ejemplo de Barbería Contrapelo (negocio ficticio).
 *
 * Copia este archivo como inc/config.php y cambia lo que necesites.
 * Si inc/config.php no existe, la app usa este archivo tal cual
 * (valores por defecto de XAMPP: localhost, root, sin contraseña).
 *
 * Credenciales de demo que crea instalar.php (solo para pruebas en local):
 *   admin  / demo1234   (Rafa, rol admin)
 *   marina / demo1234   (Marina, rol barbero)
 */

// Zona horaria: todo se calcula en PHP y se guarda la hora local en DATETIME.
// No se cambia la zona horaria de MySQL.
date_default_timezone_set('Europe/Madrid');

// --- Base de datos ---
const DB_HOST    = 'localhost';
const DB_PUERTO  = 3306;
const DB_NOMBRE  = 'barberia_contrapelo';
const DB_USUARIO = 'root';
const DB_CLAVE   = '';

// URL pública completa, sin barra final. Vacía = se calcula sola a partir de la petición.
// Ejemplo: 'https://midominio.es/barberia'
const BASE_URL = '';

// --- Datos del negocio (todo inventado) ---
const NOMBRE_NEGOCIO    = 'Barbería Contrapelo';
const NOMBRE_CORTO      = 'Contrapelo';
const DIRECCION         = 'Calle Inventada 12, Sevilla';
const WHATSAPP_BARBERIA = '34600000000'; // marcador de posición, NO es un número real

// --- Reglas de reserva ---
const PASO_MIN           = 15;  // los huecos empiezan cada 15 minutos
const ANTELACION_MIN     = 30;  // no se puede reservar con menos de 30 min de antelación
const DIAS_VISTA         = 30;  // se puede reservar hasta 30 días vista
const CANCELAR_HASTA_MIN = 120; // el cliente puede cancelar hasta 2 horas antes

// --- Seguridad ---
const INTENTOS_MAX         = 5;   // intentos fallidos permitidos por IP...
const INTENTOS_VENTANA_MIN = 15;  // ...en esta ventana de minutos
const SESION_INACTIVA_MIN  = 480; // el panel cierra la sesión tras 8 h sin uso

// true solo en desarrollo: muestra el detalle de los errores de base de datos
const MODO_DEBUG = false;
