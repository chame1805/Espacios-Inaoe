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
    <?php endif; ?>
    <li>
        <a href="../solicitudes/solicitudes.php" class="<?= _sidebarActive('solicitudes') ?>">
            <i class="fas fa-file-alt mr-2"></i>Solicitudes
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