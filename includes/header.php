<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_URL')) {
    define('BASE_URL', '/slj-jacaranda');
}
require_once __DIR__ . '/componentes.php';

// Datos para la barra de navegación (con prefijo para no chocar con variables de cada página)
$slj_pagina   = basename($_SERVER['PHP_SELF']);
$slj_admin    = (isset($_SESSION['rol']) && $_SESSION['rol'] == 'admin');
$slj_nombre   = $_SESSION['nombre'] ?? '';
$slj_inicial  = $slj_nombre !== '' ? mb_strtoupper(mb_substr($slj_nombre, 0, 1, 'UTF-8'), 'UTF-8') : '';
$slj_carrito  = isset($_SESSION['carrito']) ? count($_SESSION['carrito']) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Lectura Jacaranda (SLJ)</title>

    <!-- Tipografía Inter (sustituto de Aave Repro, según DESIGN.md) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 e iconos (se mantienen para los módulos aún no rediseñados) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <!-- Estilos propios del SLJ (deben ir después de Bootstrap) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/slj.css">
</head>
<body>

<header class="slj-nav-wrap">
    <nav class="navbar navbar-expand-lg slj-nav">
        <div class="container">
            <a class="slj-brand" href="<?= BASE_URL ?>/index.php">
                <span class="slj-brand-mark"><i class="bi bi-book-half"></i></span>
                Librería Jacaranda
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Enlaces principales -->
                <ul class="navbar-nav mx-lg-auto mt-3 mt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $slj_pagina === 'catalogo.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modulos/catalogo.php"><i class="bi bi-journal-bookmark"></i> Catálogo</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $slj_pagina === 'sugerencias.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modulos/sugerencias.php"><i class="bi bi-lightbulb"></i> Sugerencias</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $slj_pagina === 'notificaciones.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modulos/notificaciones.php"><i class="bi bi-bell"></i> Avisos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $slj_pagina === 'prestamos.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modulos/prestamos.php"><i class="bi bi-clock-history"></i> Préstamos</a>
                    </li>
                </ul>

                <!-- Carrito y usuario -->
                <ul class="navbar-nav align-items-lg-center gap-lg-2 mt-2 mt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $slj_pagina === 'carrito.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modulos/carrito.php">
                            <i class="bi bi-cart3"></i> Carrito
                            <?php if ($slj_carrito > 0): ?>
                                <span class="slj-cart-count"><?= $slj_carrito ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <?php if ($slj_nombre !== ''): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle slj-user" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="slj-avatar"><?= slj_e($slj_inicial) ?></span>
                                <span><?= slj_e($slj_nombre) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <!-- Opciones de cliente -->
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/perfil.php"><i class="bi bi-person-vcard"></i> Mi Perfil</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/favoritos.php"><i class="bi bi-heart"></i> Mis Favoritos</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/historial_compras.php"><i class="bi bi-bag-check"></i> Mis Compras</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/garantias.php"><i class="bi bi-shield-exclamation"></i> Devoluciones y Garantías</a></li>

                                <!-- Opciones exclusivas de administrador -->
                                <?php if ($slj_admin): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><h6 class="dropdown-header">Administración</h6></li>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/panel_admin.php"><i class="bi bi-speedometer2"></i> Panel Principal</a></li>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/admin_usuarios.php"><i class="bi bi-people"></i> Gestión de Usuarios</a></li>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/modulos/admin_envios.php"><i class="bi bi-truck"></i> Gestión de Envíos</a></li>
                                <?php endif; ?>

                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/acciones/cerrar_sesion.php"><i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a class="slj-btn slj-btn-dark slj-btn-sm" href="<?= BASE_URL ?>/modulos/login.php"><i class="bi bi-person"></i> Iniciar Sesión</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main>
<?php if (empty($layout_completo)): ?>
<div class="container slj-pagina">
<?php endif; ?>