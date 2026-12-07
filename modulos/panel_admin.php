<?php
include '../config/conexion.php';
include '../includes/header.php';

// Errores y datos escritos que dejó guardar_libro.php (se muestran una sola vez)
$errores_libro = $_SESSION['libro_errores'] ?? [];
$old = $_SESSION['libro_old'] ?? [];
unset($_SESSION['libro_errores'], $_SESSION['libro_old']);

function old($campo, $old) {
    return htmlspecialchars((string)($old[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
}

// Patrón HTML: solo letras (con acentos, ñ, ü) y espacios entre palabras
$pat_letras = '[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*';
// Patrón HTML para el título: letras y números, con espacios entre palabras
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
?>

<div class="container mt-4 mb-5">
    <h2 class="mb-4" style="color: #6f42c1;"><i class="bi bi-speedometer2"></i> Panel de Administración - Inventario</h2>

    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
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
                    <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Formulario para agregar libros -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header text-white fw-bold" style="background-color: #6f42c1;">
                    Registrar Nuevo Libro
                </div>
                <div class="card-body">
                    <form action="../acciones/guardar_libro.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control" required maxlength="20"
                                   pattern="[A-Za-z0-9]+"
                                   title="Solo letras y números, sin espacios ni guiones."
                                   value="<?php echo old('isbn', $old); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Título</label>
                            <input type="text" name="titulo" class="form-control" required maxlength="100"
                                   pattern="<?php echo $pat_titulo; ?>"
                                   title="Solo letras, números y espacios."
                                   value="<?php echo old('titulo', $old); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Autor</label>
                            <input type="text" name="autor" class="form-control" required maxlength="100"
                                   pattern="<?php echo $pat_letras; ?>"
                                   title="Solo letras y espacios."
                                   value="<?php echo old('autor', $old); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">URL de la Portada</label>
                            <input type="url" name="imagen_portada" class="form-control" placeholder="https://ejemplo.com/imagen.jpg"
                                   value="<?php echo old('imagen_portada', $old); ?>">
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Editorial</label>
                                <input type="text" name="editorial" class="form-control" maxlength="100"
                                       pattern="<?php echo $pat_letras; ?>"
                                       title="Solo letras y espacios."
                                       value="<?php echo old('editorial', $old); ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Género</label>
                                <input type="text" name="genero" class="form-control" maxlength="100"
                                       pattern="<?php echo $pat_letras; ?>"
                                       title="Solo letras y espacios."
                                       value="<?php echo old('genero', $old); ?>">
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="form-label">Precio ($)</label>
                                <input type="number" step="0.01" min="0.01" max="999999.99" name="precio" class="form-control" required
                                       title="Debe ser un número positivo mayor a 0."
                                       value="<?php echo old('precio', $old); ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Existencias</label>
                                <input type="number" step="1" min="0" max="100000" name="existencias" class="form-control" required
                                       title="Debe ser un número entero positivo."
                                       value="<?php echo old('existencias', $old); ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn text-white w-100" style="background-color: #6f42c1;">
                            <i class="bi bi-save"></i> Guardar Libro
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabla de Inventario -->
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                    <span>Inventario Actual</span>
                    
                    <form action="panel_admin.php" method="GET" class="d-flex" style="width: 300px;">
                        <input type="text" name="buscar_admin" class="form-control form-control-sm me-2" placeholder="Buscar ISBN, título o autor..." value="<?php echo htmlspecialchars($buscar_admin); ?>">
                        <button type="submit" class="btn btn-sm btn-secondary" title="Buscar"><i class="bi bi-search"></i></button>
                        <?php if($buscar_admin != ''): ?>
                            <a href="panel_admin.php" class="btn btn-sm btn-outline-light ms-1" title="Limpiar búsqueda"><i class="bi bi-x-circle"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ISBN</th>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($resultado->num_rows > 0): ?>
                                <?php while($libro = $resultado->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($libro['isbn']); ?></td>
                                        <td><?php echo htmlspecialchars($libro['titulo']); ?></td>
                                        <td><?php echo htmlspecialchars($libro['autor']); ?></td>
                                        <td>$<?php echo number_format($libro['precio'], 2); ?></td>
                                        <td>
                                            <span class="badge <?php echo ($libro['existencias'] <= 5) ? 'bg-danger' : 'bg-success'; ?>">
                                                <?php echo $libro['existencias']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="editar_libro.php?id=<?= $libro['id_libro'] ?>" class="btn btn-sm btn-warning mb-1" title="Editar">
                                                <i class="bi bi-pencil-square"></i> Editar
                                            </a>
                                            <a href="../acciones/eliminar_libro.php?id=<?= $libro['id_libro'] ?>" class="btn btn-sm btn-danger mb-1" onclick="return confirm('¿Estás seguro de que deseas eliminar este libro del inventario?');" title="Eliminar">
                                                <i class="bi bi-trash"></i> Eliminar
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4">No se encontraron libros en el inventario.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>