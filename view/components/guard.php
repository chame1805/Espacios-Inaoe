<?php
// Bootstrap compartido de las vistas HTML: agrupa lo que antes cada vista repetía por su cuenta
// (zona horaria, sesión, headers de no-cache, guard de login/rol) en un solo punto. No genera HTML.

// Aplica el guard de acceso de una vista y regresa los datos de sesión que las vistas necesitan
// para pintar el header (nombre, rol, id de usuario). $requireRole = null solo exige login;
// pasar un rol (p. ej. 'admin') además exige que el usuario en sesión tenga ese rol.
function view_guard(?string $requireRole = null): array {
    date_default_timezone_set("America/Mexico_City");
    require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
    \Auth::bootstrap(); // asegura que la sesión esté iniciada

    header("Cache-Control: no-cache, must-revalidate"); // evita que el navegador cachee páginas con datos de sesión
    header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); // fecha en el pasado, fuerza la revalidación

    \Auth::requireLogin('../../index.php'); // corta y redirige al login si no hay sesión activa
    if ($requireRole !== null) { // la vista exige además un rol específico
        \Auth::requireRole($requireRole, '../inicio/inicio.php'); // corta y redirige a inicio si el rol no coincide
    }

    $nombre = $_SESSION['name'] ?? 'Usuario'; // nombre para mostrar en el header de la vista
    return [
        'nombre'     => $nombre,
        'rol'        => $_SESSION['rol']        ?? '',
        'id_usuario' => $_SESSION['id_usuario'] ?? 0,
        'corto'      => strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre, // versión truncada para espacios chicos del header
    ];
}

// Escapa un valor para insertarlo seguro dentro de HTML (previene XSS). Compartida entre vistas.
function h($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
