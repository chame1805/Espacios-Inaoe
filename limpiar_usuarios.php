<?php
require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

require_once 'model/db_connection.php';

echo "<h2>🗑️ Eliminar Usuarios No Verificados</h2>";

$con = new DBconnection();
$con->openDB();

// Mostrar usuarios no verificados
$result = $con->query("SELECT id_usuario, correo_institucional, nombre_completo, fecha_registro FROM usuarios WHERE email_verificado_at IS NULL OR activo = false ORDER BY fecha_registro DESC");

$usuarios = [];
while ($row = pg_fetch_assoc($result)) {
    $usuarios[] = $row;
}

echo "<h3>📋 Usuarios encontrados (" . count($usuarios) . "):</h3>";

if (count($usuarios) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Correo</th><th>Nombre</th><th>Fecha Registro</th></tr>";

    foreach ($usuarios as $usuario) {
        echo "<tr>";
        echo "<td>{$usuario['correo_institucional']}</td>";
        echo "<td>{$usuario['nombre_completo']}</td>";
        echo "<td>{$usuario['fecha_registro']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Si se confirma eliminar
    if (isset($_GET['confirmar']) && $_GET['confirmar'] == 'si') {
        echo "<hr><h3>🔄 Eliminando usuarios...</h3>";

        $deleteResult = $con->query("DELETE FROM usuarios WHERE email_verificado_at IS NULL OR activo = false");

        if ($deleteResult) {
            $affected = pg_affected_rows($deleteResult);
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>✅ ¡Eliminación exitosa!</h4>";
            echo "<p><strong>$affected usuarios eliminados</strong></p>";
            echo "<p>Los correos están disponibles para registrarse nuevamente.</p>";
            echo "</div>";
            echo "<p><a href='?' style='background: blue; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>🔄 Recargar página</a></p>";
        } else {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px;'>";
            echo "<h4>❌ Error al eliminar</h4>";
            echo "<p>" . $con->lastError() . "</p>";
            echo "</div>";
        }
    } else {
        echo "<hr>";
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>⚠️ ¿Eliminar estos usuarios?</h4>";
        echo "<p>Esta acción <strong>NO se puede deshacer</strong>. Solo elimina usuarios que no han verificado su correo.</p>";
        echo "</div>";

        echo "<div style='text-align: center; margin: 20px 0;'>";
        echo "<a href='?confirmar=si' style='background: #dc3545; color: white; padding: 15px 25px; text-decoration: none; border-radius: 5px; margin: 10px; font-weight: bold;'>🗑️ SÍ, ELIMINAR TODOS</a>";
        echo "<a href='/' style='background: #6c757d; color: white; padding: 15px 25px; text-decoration: none; border-radius: 5px; margin: 10px;'>❌ Cancelar</a>";
        echo "</div>";
    }
} else {
    echo "<div style='background: #d1ecf1; color: #0c5460; padding: 15px; border: 1px solid #bee5eb; border-radius: 5px;'>";
    echo "<h4>📄 No hay usuarios para eliminar</h4>";
    echo "<p>No se encontraron usuarios sin verificar en la base de datos.</p>";
    echo "</div>";
    echo "<p><a href='/' style='background: blue; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>🏠 Volver al inicio</a></p>";
}

$con->closeDB();
?>