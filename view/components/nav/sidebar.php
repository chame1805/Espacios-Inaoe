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
        require_once __DIR__ . '/../../../model/solicitudes/model_solicitudes.php';
        $_solicitudesPendientes = (new solicitudes())->countPendientes();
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
        <a href="../inicio/inicio.php" class="<?= _sidebarActive('inicio') ?>">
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