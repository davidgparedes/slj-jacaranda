<?php
$layout_completo = true;
include '../includes/header.php';
include '../config/conexion.php';

$id_libro = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query = $conexion->query("SELECT * FROM libros WHERE id_libro = $id_libro");
$libro = $query ? $query->fetch_assoc() : null;

if (!$libro): ?>
    <section class="slj-section">
        <div class="container">
            <div class="slj-vacio">
                <div class="slj-vacio-icono"><i class="bi bi-journal-x"></i></div>
                <h3>No encontramos este libro</h3>
                <p class="text-muted">Es posible que ya no esté disponible en el catálogo.</p>
                <a href="catalogo.php" class="slj-btn slj-btn-dark mt-2">Volver al Catálogo</a>
            </div>
        </div>
    </section>
    <?php
    include '../includes/footer.php';
    exit();
endif;

// Calcular promedio de calificaciones
$promedio_q = $conexion->query("SELECT AVG(calificacion) as prom FROM comentarios WHERE id_libro = $id_libro");
$prom_data = $promedio_q ? $promedio_q->fetch_assoc() : [];
$promedio = round($prom_data['prom'] ?? 0, 1);

$portada = !empty($libro['imagen_portada']) ? $libro['imagen_portada'] : '';
$stock = (int)($libro['existencias'] ?? 0);
?>

<!-- ===== INFORMACIÓN DEL LIBRO ===== -->
<section class="slj-page-head" style="padding-bottom: 64px;">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-md-5 col-lg-4">
                <div class="slj-detalle-cover">
                    <?php if ($portada !== ''): ?>
                        <img src="<?= htmlspecialchars($portada) ?>" alt="Portada de <?= htmlspecialchars($libro['titulo']) ?>">
                    <?php else: ?>
                        <div class="slj-cover-vacia"><i class="bi bi-book"></i><span><?= htmlspecialchars($libro['titulo']) ?></span></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-7 col-lg-8">
                <?php if (!empty($libro['genero'])): ?>
                    <div class="slj-detalle-genero"><?= htmlspecialchars($libro['genero']) ?></div>
                <?php endif; ?>
                <h1 class="slj-detalle-titulo"><?= htmlspecialchars($libro['titulo']) ?></h1>
                <p class="slj-detalle-autor"><?= htmlspecialchars($libro['autor']) ?> | <?= htmlspecialchars($libro['editorial']) ?></p>

                <div class="slj-meta">
                    <span class="slj-pill-info"><i class="bi bi-file-earmark-text"></i> Formato: <?= htmlspecialchars($libro['formato']) ?></span>
                    <span class="slj-pill-info"><i class="bi bi-star-fill"></i> <?= $promedio ?> / 5</span>
                    <?php if ($stock === 0): ?>
                        <span class="slj-pill-info"><i class="bi bi-box-seam"></i> Agotado</span>
                    <?php elseif ($stock <= 5): ?>
                        <span class="slj-pill-info"><i class="bi bi-box-seam"></i> ¡Últimas <?= $stock ?> piezas!</span>
                    <?php else: ?>
                        <span class="slj-pill-info"><i class="bi bi-box-seam"></i> Disponible: <?= $stock ?></span>
                    <?php endif; ?>
                </div>

                <h2 class="h5 mb-2">Sinopsis</h2>
                <p class="slj-sinopsis"><?= htmlspecialchars($libro['sinopsis']) ?></p>

                <div class="slj-detalle-precio">$<?= number_format($libro['precio'], 2) ?> MXN</div>

                <div class="slj-detalle-acciones">
                    <?php if ($stock > 0): ?>
                        <a href="../acciones/procesar_compra.php?accion=agregar&amp;id=<?= (int)$libro['id_libro'] ?>" class="slj-btn slj-btn-violet">
                            <i class="bi bi-cart-plus"></i> Agregar al Carrito
                        </a>
                    <?php else: ?>
                        <span class="slj-btn" aria-disabled="true"><i class="bi bi-cart-x"></i> Sin existencias</span>
                    <?php endif; ?>
                    <a href="catalogo.php" class="slj-btn slj-btn-ghost">Volver al Catálogo</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== SECCIÓN DE RESEÑAS ===== -->
<section class="slj-section" style="padding-top: 64px;">
    <div class="container" style="max-width: 860px;">
        <h2 class="slj-title mb-4">Reseñas y Comentarios</h2>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'comentario_ok'): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> ¡Tu reseña se ha publicado correctamente!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['id_usuario'])): ?>
            <form action="../acciones/guardar_comentario.php" method="POST" class="slj-form-card">
                <input type="hidden" name="id_libro" value="<?= (int)$libro['id_libro'] ?>">

                <div class="mb-3">
                    <label class="form-label fw-medium" for="calificacion">Calificación:</label>
                    <select id="calificacion" name="calificacion" class="form-select" style="max-width: 300px;" required>
                        <option value="5">⭐⭐⭐⭐⭐ Excelente (5/5)</option>
                        <option value="4">⭐⭐⭐⭐ Muy bueno (4/5)</option>
                        <option value="3">⭐⭐⭐ Bueno (3/5)</option>
                        <option value="2">⭐⭐ Regular (2/5)</option>
                        <option value="1">⭐ Malo (1/5)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium" for="comentario">Tu comentario:</label>
                    <textarea id="comentario" name="comentario" class="form-control" rows="3" placeholder="¿Qué te pareció este libro? Comparte tu opinión con la comunidad..." required></textarea>
                </div>

                <button type="submit" class="slj-btn slj-btn-dark">
                    <i class="bi bi-send"></i> Publicar Reseña
                </button>
            </form>
        <?php else: ?>
            <div class="slj-aviso">
                <i class="bi bi-info-circle"></i>
                <span>Debes <a href="login.php" class="alert-link">iniciar sesión</a> para poder dejar una calificación y reseña.</span>
            </div>
        <?php endif; ?>

        <h3 class="h5 mb-3">Opiniones de los lectores</h3>
        <?php
        $id_libro_actual = (int)$libro['id_libro'];
        $query_comentarios = $conexion->query("SELECT c.calificacion, c.comentario, c.fecha, u.nombre FROM comentarios c JOIN usuarios u ON c.id_usuario = u.id_usuario WHERE c.id_libro = $id_libro_actual ORDER BY c.fecha DESC");

        if ($query_comentarios && $query_comentarios->num_rows > 0):
            while ($comentario = $query_comentarios->fetch_assoc()):
                $estrellas = max(0, min(5, (int)$comentario['calificacion']));
                $inicial = mb_strtoupper(mb_substr($comentario['nombre'], 0, 1, 'UTF-8'), 'UTF-8');
        ?>
            <article class="slj-resena">
                <div class="slj-resena-head">
                    <span class="slj-resena-autor">
                        <span class="slj-avatar"><?= htmlspecialchars($inicial) ?></span>
                        <?= htmlspecialchars($comentario['nombre']) ?>
                    </span>
                    <span class="slj-estrellas" aria-label="<?= $estrellas ?> de 5 estrellas">
                        <?= str_repeat('<i class="bi bi-star-fill"></i>', $estrellas) ?>
                    </span>
                </div>
                <p>"<?= htmlspecialchars($comentario['comentario']) ?>"</p>
                <small><?= date('d/m/Y H:i', strtotime($comentario['fecha'])) ?></small>
            </article>
        <?php
            endwhile;
        else:
        ?>
            <div class="slj-resena-vacia">Aún no hay reseñas para este libro. ¡Sé el primero en dar tu opinión!</div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>