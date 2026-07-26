<?php

class Auth
{
    public static function bootstrap(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function requireLogin(string $redirectPath): void
    {
        if (!isset($_SESSION['username'])) {
            header('Location: ' . $redirectPath);
            exit();
        }
    }

    public static function requireRole(string $role, string $redirectPath): void
    {
        if (($_SESSION['rol'] ?? null) !== $role) {
            header('Location: ' . $redirectPath);
            exit();
        }
    }

    public static function requireLoginJson(): void
    {
        if (!isset($_SESSION['username'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'No autenticado']);
            exit();
        }
    }

    public static function requireRoleJson(string $role): void
    {
        if (($_SESSION['rol'] ?? null) !== $role) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            exit();
        }
    }
}
