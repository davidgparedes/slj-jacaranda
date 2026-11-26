<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

$layout_completo = true;
include '../includes/header.php';

$libros = $conexion->query("SELECT * FROM libros");
?>

<section class="slj-page-head">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 class="slj-title"><i class="bi bi-journal-text"></i> Gestión de Inventario</h1>
                <p class="slj-sub">Edita o elimina títulos del catálogo.</p>
            </div>
            <a href="panel_admin.php" class="slj-btn slj-btn-dark slj-btn-sm"><i class="bi bi-journal-plus"></i> Registrar libro</a>
        </div>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <div class="slj-cart-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr><th class="px-3">ID</th><th>Título</th><th>Autor</th><th>Precio</th><th>Stock</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($libros && $libros->num_rows > 0): ?>
                            <?php while ($libro = $libros->fetch_assoc()): ?>
                            <tr>
                                <td class="px-3"><?= (int)$libro['id_libro'] ?></td>
                                <td class="fw-medium"><?= htmlspecialchars($libro['titulo']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($libro['autor']) ?></td>
                                <td>$<?= number_format($libro['precio'], 2) ?></td>
                                <td>
                                    <span class="slj-estado <?= ($libro['existencias'] <= 5) ? 'vencido' : 'normal' ?>"><?= (int)$libro['existencias'] ?></span>
                                </td>
                                <td>
                                    <a href="editar_libro.php?id=<?= (int)$libro['id_libro'] ?>" class="slj-icon-btn" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                                    <a href="../acciones/eliminar_libro.php?id=<?= (int)$libro['id_libro'] ?>" class="slj-icon-btn" title="Eliminar" aria-label="Eliminar" onclick="return confirm('¿Seguro que deseas eliminar este libro del catálogo?');"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No hay libros en el inventario.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>