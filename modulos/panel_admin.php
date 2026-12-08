<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

$layout_completo = true;
include '../includes/header.php';

// Errores y datos escritos que dejó guardar_libro.php (se muestran una sola vez)
$errores_libro = $_SESSION['libro_errores'] ?? [];
$old = $_SESSION['libro_old'] ?? [];
unset($_SESSION['libro_errores'], $_SESSION['libro_old']);

function old_libro($campo, $old) {
    return htmlspecialchars((string)($old[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
}

// Patrones HTML (el servidor vuelve a validar en guardar_libro.php)
// Solo letras (con acentos, ñ, ü) y espacios entre palabras
$pat_letras = '[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*';
// Título: letras y números, con espacios entre palabras (permite títulos como 1984)
$pat_titulo = '[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9]+)*';

// Lógica para el buscador en el panel de administrador
$buscar_admin = isset($_GET['buscar_admin']) ? trim($_GET['buscar_admin']) : '';

if ($buscar_admin != '') {
    // Consulta preparada: el texto buscado NUNCA se concatena al SQL
    $like = '%' . $buscar_admin . '%';
    $stmt = $conexion->prepare("SELECT * FROM libros WHERE titulo LIKE ? OR autor LIKE ? OR isbn LIKE ? ORDER BY id_libro DESC");
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conexion->query("SELECT * FROM libros ORDER BY id_libro DESC");
}

// Cifras rápidas del inventario
$stats = ['titulos' => 0, 'ejemplares' => 0, 'bajos' => 0];
if ($r = $conexion->query("SELECT COUNT(*) AS titulos, COALESCE(SUM(existencias), 0) AS ejemplares, COALESCE(SUM(existencias <= 5), 0) AS bajos FROM libros")) {
    $stats = $r->fetch_assoc();
}
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-speedometer2"></i> Panel de Administración - Inventario</h1>
        <p class="slj-sub">Registra libros, controla existencias y entra a usuarios y envíos.</p>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="admin_usuarios.php" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-people"></i> Gestión de Usuarios</a>
            <a href="admin_envios.php" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-truck"></i> Gestión de Envíos</a>
        </div>

        <div class="slj-stats" style="margin-top: 32px; padding-bottom: 8px;">
            <div>
                <div class="slj-stat-num"><?= (int)$stats['titulos'] ?></div>
                <div class="slj-stat-label">Títulos registrados</div>
            </div>
            <div>
                <div class="slj-stat-num"><?= (int)$stats['ejemplares'] ?></div>
                <div class="slj-stat-label">Ejemplares en inventario</div>
            </div>
            <div>
                <div class="slj-stat-num"><?= (int)$stats['bajos'] ?></div>
                <div class="slj-stat-label">Títulos con 5 piezas o menos</div>
            </div>
        </div>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> Libro guardado correctamente en el catálogo.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errores_libro)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong><i class="bi bi-exclamation-octagon"></i> No se guardó el libro. Corrige lo siguiente:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errores_libro as $err): ?>
                        <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Formulario para agregar libros -->
            <div class="col-lg-4">
                <h2 class="slj-subtitulo"><i class="bi bi-journal-plus"></i> Registrar Nuevo Libro</h2>
                <div class="slj-form-card mb-0">
                    <form action="../acciones/guardar_libro.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="isbn">ISBN</label>
                            <input type="text" id="isbn" name="isbn" class="form-control" required maxlength="20"
                                   pattern="[A-Za-z0-9]+"
                                   title="Solo letras y números, sin espacios ni guiones."
                                   value="<?= old_libro('isbn', $old) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="titulo">Título</label>
                            <input type="text" id="titulo" name="titulo" class="form-control" required maxlength="100"
                                   pattern="<?= $pat_titulo ?>"
                                   title="Solo letras, números y espacios."
                                   value="<?= old_libro('titulo', $old) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="autor">Autor</label>
                            <input type="text" id="autor" name="autor" class="form-control" required maxlength="100"
                                   pattern="<?= $pat_letras ?>"
                                   title="Solo letras y espacios."
                                   value="<?= old_libro('autor', $old) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="imagen_portada">URL de la Portada</label>
                            <input type="url" id="imagen_portada" name="imagen_portada" class="form-control" placeholder="https://ejemplo.com/imagen.jpg"
                                   value="<?= old_libro('imagen_portada', $old) ?>">
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-medium" for="editorial">Editorial</label>
                                <input type="text" id="editorial" name="editorial" class="form-control" maxlength="100"
                                       pattern="<?= $pat_letras ?>"
                                       title="Solo letras y espacios."
                                       value="<?= old_libro('editorial', $old) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-medium" for="genero">Género</label>
                                <input type="text" id="genero" name="genero" class="form-control" maxlength="100"
                                       pattern="<?= $pat_letras ?>"
                                       title="Solo letras y espacios."
                                       value="<?= old_libro('genero', $old) ?>">
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="form-label fw-medium" for="precio">Precio ($)</label>
                                <input type="number" step="0.01" min="0.01" max="999999.99" id="precio" name="precio" class="form-control" required
                                       title="Debe ser un número positivo mayor a 0."
                                       value="<?= old_libro('precio', $old) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-medium" for="existencias">Existencias</label>
                                <input type="number" step="1" min="0" max="100000" id="existencias" name="existencias" class="form-control" required
                                       title="Debe ser un número entero positivo."
                                       value="<?= old_libro('existencias', $old) ?>">
                            </div>
                        </div>
                        <button type="submit" class="slj-btn slj-btn-dark slj-btn-block">
                            <i class="bi bi-save"></i> Guardar Libro
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tabla de Inventario -->
            <div class="col-lg-8">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <h2 class="slj-subtitulo mb-0"><i class="bi bi-box-seam"></i> Inventario Actual</h2>

                    <form action="panel_admin.php" method="GET" class="d-flex gap-2" style="min-width: 280px;" role="search">
                        <input type="text" name="buscar_admin" class="form-control form-control-sm" placeholder="Buscar ISBN, título o autor..." value="<?= htmlspecialchars($buscar_admin) ?>" aria-label="Buscar en el inventario">
                        <button type="submit" class="slj-btn slj-btn-dark slj-btn-sm" title="Buscar"><i class="bi bi-search"></i></button>
                        <?php if ($buscar_admin != ''): ?>
                            <a href="panel_admin.php" class="slj-btn slj-btn-ghost slj-btn-sm" title="Limpiar búsqueda"><i class="bi bi-x-circle"></i></a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="slj-cart-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th class="px-3">ISBN</th>
                                    <th>Título</th>
                                    <th>Autor</th>
                                    <th>Precio</th>
                                    <th>Stock</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($resultado && $resultado->num_rows > 0): ?>
                                    <?php while ($libro = $resultado->fetch_assoc()): ?>
                                        <tr>
                                            <td class="px-3"><?= htmlspecialchars($libro['isbn']) ?></td>
                                            <td class="fw-medium"><?= htmlspecialchars($libro['titulo']) ?></td>
                                            <td class="text-muted"><?= htmlspecialchars($libro['autor']) ?></td>
                                            <td>$<?= number_format($libro['precio'], 2) ?></td>
                                            <td>
                                                <span class="slj-estado <?= ($libro['existencias'] <= 5) ? 'vencido' : 'normal' ?>">
                                                    <?= (int)$libro['existencias'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <a href="editar_libro.php?id=<?= (int)$libro['id_libro'] ?>" class="slj-btn slj-btn-ghost slj-btn-sm" title="Editar">
                                                        <i class="bi bi-pencil-square"></i> Editar
                                                    </a>
                                                    <a href="../acciones/eliminar_libro.php?id=<?= (int)$libro['id_libro'] ?>" class="slj-btn slj-btn-ghost slj-btn-sm" onclick="return confirm('¿Estás seguro de que deseas eliminar este libro del inventario?');" title="Eliminar">
                                                        <i class="bi bi-trash"></i> Eliminar
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-5 text-muted">No se encontraron libros en el inventario.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>