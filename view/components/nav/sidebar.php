<?php
// Detecta la página activa según la ruta actual
$_paginaActual = basename($_SERVER['PHP_SELF']);
$_dirActual    = basename(dirname($_SERVER['PHP_SELF']));
$_rolActual    = $_SESSION['rol'] ?? '';

function _sidebarActive($dir, $file = null) {
    global $_paginaActual, $_dirActual;
    if ($file) return ($_dirActual === $dir && $_paginaActual === $file) ? 'active-link' : '';
    return ($_dirActual === $dir) ? 'active-link' : '';
}

$_solicitudesPendientes = 0;
if ($_rolActual === 'admin') {
    try {
        $__root = dirname(__FILE__);
        for ($__i = 0; $__i < 3; $__i++) $__root = dirname($__root);
        $__dbFile = $__root . '/model/db_connection.php';
        if (!class_exists('DBconnection') && file_exists($__dbFile)) require_once $__dbFile;
        if (class_exists('DBconnection')) {
            $__con = new DBconnection(); $__con->openDB();
            $__res = $__con->query("SELECT COUNT(*) AS n FROM solicitudes_espacios WHERE estado = 'pendiente'");
            if ($__res) { $__row = pg_fetch_assoc($__res); $_solicitudesPendientes = intval($__row['n'] ?? 0); }
            $__con->closeDB();
        }
    } catch (Exception $__e) {}
}
?>
<ul class="nav sidebar-nav">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <span style="color:white;font-weight:bold;font-size:18px;">INAOE</span>
        </div>
    </div>

    <li>
        <a href="../home/home.php" class="<?= _sidebarActive('home') ?>">
            <i class="fas fa-chart-line mr-2"></i>Dashboard
        </a>
    </li>
    <?php if ($_rolActual !== 'alumno'): ?>
    <li>
        <a href="../edificios/edificios.php" class="<?= _sidebarActive('edificios') ?>">
            <i class="fas fa-building mr-2"></i>Edificios y Espacios
        </a>
    </li>
    <li>
        <a href="../reporte_alumnos/reporte_alumnos.php" class="<?= _sidebarActive('reporte_alumnos') ?>">
            <i class="fas fa-table mr-2"></i>Reporte de Alumnos
        </a>
    </li>
    <?php endif; ?>
    <li>
        <a href="../solicitudes/solicitudes.php" class="<?= _sidebarActive('solicitudes') ?>" style="display:flex;align-items:center;justify-content:space-between;">
            <span><i class="fas fa-file-alt mr-2"></i>Solicitudes</span>
            <?php if ($_rolActual === 'admin' && $_solicitudesPendientes > 0): ?>
            <span class="badge badge-danger" style="font-size:11px;min-width:20px;"><?= $_solicitudesPendientes ?></span>
            <?php endif; ?>
        </a>
    </li>
    <?php if ($_rolActual === 'admin'): ?>
    <li>
        <a href="../usuarios/usuarios.php" class="<?= _sidebarActive('usuarios') ?>">
            <i class="fas fa-users mr-2"></i>Usuarios
        </a>
    </li>
    <?php endif; ?>
    <li>
        <a href="../perfil/perfil.php" class="<?= _sidebarActive('perfil') ?>">
            <i class="fas fa-user-circle mr-2"></i>Mi Perfil
        </a>
    </li>
    <li>
        <a href="#" id="btnLogout">
            <i class="fas fa-sign-out-alt mr-2"></i>Cerrar sesión
        </a>
    </li>
</ul>