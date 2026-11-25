<?php
include 'config/conexion.php';

// Esta página usa el ancho completo (el hero y las bandas manejan su propio contenedor)
$layout_completo = true;
include 'includes/header.php';

$logueado = isset($_SESSION['id_usuario']);

// Cifras reales del catálogo
$stats = ['titulos' => 0, 'generos' => 0, 'ejemplares' => 0];
if ($r = $conexion->query("SELECT COUNT(*) AS titulos, COUNT(DISTINCT NULLIF(genero, '')) AS generos, COALESCE(SUM(existencias), 0) AS ejemplares FROM libros")) {
    $stats = $r->fetch_assoc();
}

// Tres portadas para el abanico del hero (si faltan, se rellenan con tarjetas vacías)
$portadas = [];
$q = $conexion->query("SELECT id_libro, titulo, imagen_portada FROM libros WHERE imagen_portada IS NOT NULL AND imagen_portada <> '' ORDER BY id_libro DESC LIMIT 3");
while ($q && $row = $q->fetch_assoc()) {
    $portadas[] = $row;
}
while (count($portadas) < 3) {
    $portadas[] = null;
}

// Últimos libros agregados
$novedades = $conexion->query("SELECT * FROM libros ORDER BY id_libro DESC LIMIT 4");
?>

<!-- ===== HERO ===== -->
<section class="slj-hero">
    <div class="container">
        <div class="slj-hero-grid">
            <div>
                <span class="slj-badge"><i class="bi bi-book-half"></i> Sistema de Lectura Jacaranda</span>
                <h1 class="slj-display">Lee, compra y pide prestado en un solo lugar.</h1>
                <p class="slj-lead">
                    Explora el catálogo, compra en línea y administra tus préstamos. Consulta las existencias al instante y recibe avisos antes de cada fecha de devolución.
                </p>
                <div class="slj-hero-actions">
                    <a class="slj-btn slj-btn-violet" href="<?= BASE_URL ?>/modulos/catalogo.php" role="button">
                        <i class="bi bi-search"></i> Ver Catálogo de Libros
                    </a>
                    <?php if ($logueado): ?>
                        <a class="slj-btn slj-btn-ghost" href="<?= BASE_URL ?>/modulos/prestamos.php">Mis préstamos</a>
                    <?php else: ?>
                        <a class="slj-btn slj-btn-ghost" href="<?= BASE_URL ?>/modulos/registro.php">Crear cuenta</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="slj-fan" aria-hidden="true">
                <?php foreach ($portadas as $p): ?>
                    <?php if ($p): ?>
                        <a class="slj-fan-item" href="<?= BASE_URL ?>/modulos/detalle_libro.php?id=<?= (int)$p['id_libro'] ?>" tabindex="-1">
                            <img src="<?= slj_e($p['imagen_portada']) ?>" alt="" loading="eager">
                        </a>
                    <?php else: ?>
                        <span class="slj-fan-item"><span class="slj-cover-vacia"><i class="bi bi-book"></i></span></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="slj-stats">
            <div>
                <div class="slj-stat-num"><?= (int)$stats['titulos'] ?></div>
                <div class="slj-stat-label">Títulos en el catálogo</div>
            </div>
            <div>
                <div class="slj-stat-num"><?= (int)$stats['generos'] ?></div>
                <div class="slj-stat-label">Géneros literarios</div>
            </div>
            <div>
                <div class="slj-stat-num"><?= (int)$stats['ejemplares'] ?></div>
                <div class="slj-stat-label">Ejemplares disponibles</div>
            </div>
        </div>
    </div>
</section>

<!-- ===== BANDA OSCURA: QUÉ PUEDES HACER ===== -->
<section class="slj-band-dark">
    <div class="container">
        <div class="text-center mb-5" style="max-width: 640px; margin-left: auto; margin-right: auto;">
            <span class="slj-badge"><i class="bi bi-stars"></i> Todo en un solo sistema</span>
            <h2 class="slj-title mt-4">Todo lo que necesitas para leer, sin salir del sitio</h2>
            <p class="slj-sub">Del catálogo a la devolución, cada paso queda registrado y a la vista.</p>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="slj-feature">
                    <div class="slj-feature-label"><i class="bi bi-journal-check"></i> Catálogo e inventario</div>
                    <h3>Existencias en tiempo real</h3>
                    <p>Busca por título, autor o género y revisa cuántas piezas quedan antes de decidir.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="slj-feature">
                    <div class="slj-feature-label"><i class="bi bi-cart-check"></i> Compras y envíos</div>
                    <h3>Paga en línea y sigue tu pedido</h3>
                    <p>Compra desde el carrito, registra tu dirección y consulta el estado de tu envío con su guía.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="slj-feature">
                    <div class="slj-feature-label"><i class="bi bi-clock-history"></i> Préstamos y multas</div>
                    <h3>Avisos antes de la fecha límite</h3>
                    <p>Te avisamos cuando un préstamo está por vencer. Cada día de retraso genera una multa de $10.</p>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-3 mt-5">
            <?php if ($logueado): ?>
                <a class="slj-btn slj-btn-light" href="<?= BASE_URL ?>/modulos/prestamos.php">Ver mis préstamos</a>
                <a class="slj-btn slj-btn-ghost-light" href="<?= BASE_URL ?>/modulos/notificaciones.php">Ver mis avisos</a>
            <?php else: ?>
                <a class="slj-btn slj-btn-light" href="<?= BASE_URL ?>/modulos/registro.php">Crear cuenta</a>
                <a class="slj-btn slj-btn-ghost-light" href="<?= BASE_URL ?>/modulos/login.php">Iniciar sesión</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ===== NOVEDADES ===== -->
<section class="slj-section">
    <div class="container">
        <div class="slj-section-head">
            <div>
                <h2 class="slj-title">Últimas incorporaciones</h2>
                <p class="slj-sub">Los libros más recientes que llegaron al catálogo.</p>
            </div>
            <a class="slj-btn slj-btn-ghost" href="<?= BASE_URL ?>/modulos/catalogo.php">Ver todo el catálogo</a>
        </div>

        <?php if ($novedades && $novedades->num_rows > 0): ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                <?php while ($libro = $novedades->fetch_assoc()): ?>
                    <div class="col">
                        <?php slj_tarjeta_libro($libro, [], 'catalogo', false); ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="slj-vacio">
                <div class="slj-vacio-icono"><i class="bi bi-journal-x"></i></div>
                <h3>Aún no hay libros en el catálogo</h3>
                <p class="text-muted">Cuando el administrador agregue libros, aparecerán aquí.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>