<?php

class Auth
{
    // Arranca (o reanuda) la sesión PHP si todavía no hay una activa.
    public static function bootstrap(): void
    {
        if (session_status() === PHP_SESSION_NONE) { // solo si no existe sesión ya iniciada
            session_start(); // inicia la sesión (crea/lee la cookie PHPSESSID)
        }
    }

    // Corta la ejecución y redirige si no hay usuario logueado (para páginas HTML).
    public static function requireLogin(string $redirectPath): void
    {
        if (!isset($_SESSION['username'])) { // no hay username guardado en sesión = no logueado
            header('Location: ' . $redirectPath); // manda al navegador a la ruta de login
            exit(); // detiene el script para que no se ejecute nada más
        }
    }

    // Corta la ejecución y redirige si el usuario en sesión no tiene el rol requerido.
    public static function requireRole(string $role, string $redirectPath): void
    {
        if (($_SESSION['rol'] ?? null) !== $role) { // compara el rol de sesión contra el rol pedido
            header('Location: ' . $redirectPath); // redirige si no coincide
            exit(); // detiene el script
        }
    }

    // Igual que requireLogin pero para endpoints JSON/AJAX: responde 401 en vez de redirigir.
    public static function requireLoginJson(): void
    {
        if (!isset($_SESSION['username'])) { // no hay sesión activa
            http_response_code(401); // código HTTP "no autorizado"
            header('Content-Type: application/json; charset=utf-8'); // la respuesta será JSON
            echo json_encode(['success' => false, 'message' => 'No autenticado']); // cuerpo del error
            exit(); // detiene el script, no se ejecuta el resto del controller
        }
    }

    // Igual que requireRole pero para endpoints JSON/AJAX: responde 403 en vez de redirigir.
    public static function requireRoleJson(string $role): void
    {
        if (($_SESSION['rol'] ?? null) !== $role) { // el rol de sesión no coincide con el exigido
            http_response_code(403); // código HTTP "prohibido"
            header('Content-Type: application/json; charset=utf-8'); // respuesta en JSON
            echo json_encode(['success' => false, 'message' => 'No autorizado']); // cuerpo del error
            exit(); // corta ejecución
        }
    }

    // Devuelve el token CSRF de la sesión actual, generándolo la primera vez.
    public static function csrfToken(): string
    {
        self::bootstrap(); // asegura que la sesión esté iniciada antes de leer/escribir en ella
        if (empty($_SESSION['csrf_token'])) { // si todavía no existe un token para esta sesión
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // genera 32 bytes aleatorios y los guarda en hex
        }
        return $_SESSION['csrf_token']; // regresa el token (nuevo o existente)
    }

    // Compara el token recibido del formulario contra el guardado en sesión, de forma segura contra timing attacks.
    public static function verifyCsrf(?string $token): bool
    {
        return !empty($_SESSION['csrf_token']) // debe existir un token en sesión
            && is_string($token) // el token recibido debe ser string
            && hash_equals($_SESSION['csrf_token'], $token); // comparación segura (tiempo constante)
    }
}
