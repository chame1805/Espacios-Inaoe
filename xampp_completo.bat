@echo off
echo ====================================================
echo Iniciando servidor XAMPP con PostgreSQL y OpenSSL
echo ====================================================
echo.

cd /d "C:\Users\Pan3s\Downloads\ProyectoBeca\Inaoe_establecimientos"

echo Verificando XAMPP PHP...
"C:\xampp\php\php.exe" -v
echo.

echo Verificando PostgreSQL...
"C:\xampp\php\php.exe" -m | findstr /i "pgsql"
if %ERRORLEVEL% EQU 0 (
    echo ✓ PostgreSQL encontrado en XAMPP
) else (
    echo ✗ PostgreSQL NO encontrado en XAMPP
    echo.
    echo Las extensiones PostgreSQL no están cargadas.
    echo Verifica que php.ini tenga:
    echo   extension=pdo_pgsql
    echo   extension=pgsql
    pause
)

echo.
echo Verificando OpenSSL...
"C:\xampp\php\php.exe" -m | findstr /i "openssl"
if %ERRORLEVEL% EQU 0 (
    echo ✓ OpenSSL encontrado en XAMPP
) else (
    echo ✗ OpenSSL NO encontrado en XAMPP
    pause
)

echo.
echo ===========================================
echo ✓ XAMPP con PostgreSQL y OpenSSL listo
echo ===========================================
echo.

echo Iniciando servidor completo...
"C:\xampp\php\php.exe" -S localhost:8000