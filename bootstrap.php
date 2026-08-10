<?php
// Punto de arranque común: carga el autoload de Composer y las variables
// de entorno desde .env (si existe) para que estén disponibles vía
// $_ENV/getenv() en el resto de la app (db_connection, mailer, etc.).

require_once __DIR__ . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();

function env_get(string $key, $default = null)
{
    $value = $_ENV[$key] ?? getenv($key);
    return ($value !== false && $value !== null && $value !== '') ? $value : $default;
}

function app_base_url(): string
{
    return rtrim(env_get('APP_BASE_URL', ''), '/');
}
