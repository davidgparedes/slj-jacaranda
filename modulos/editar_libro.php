<?php 
include '../includes/header.php'; 
include '../config/conexion.php';

$id = intval($_GET['id'] ?? 0);

// Si el formulario fue enviado, actualizamos los datos (consulta preparada)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $sinopsis = trim($_POST['sinopsis'] ?? '');

    $upd = $conexion->prepare("UPDATE libros SET titulo = ?, precio = ?, sinopsis = ? WHERE id_libro = ?");
    $upd->bind_param("sdsi", $titulo, $precio, $sinopsis, $id);
    $upd->execute();

    echo "<div class='alert alert-success text-center mt-3'>Libro actualizado correctamente. <a href='admin_libros.php'>Volver al inventario</a></div>";
}

$sel = $conexion->prepare("SELECT * FROM libros WHERE id_libro = ?");
$sel->bind_param("i", $id);
$sel->execute();
$libro = $sel->get_result()->fetch_assoc();

if (!$libro) {
    echo "<div class='alert alert-danger text-center mt-3'>El libro no existe. <a href='panel_admin.php'>Volver al inventario</a></div>";
    include '../includes/footer.php';
    exit();
}

// Función corta para escapar texto al imprimirlo en el HTML
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>

<div class="container mt-5 mb-5">
    <div class="card shadow p-4 col-md-8 mx-auto">
        <h4 class="text-purple fw-bold">Editar Título Bibliográfico</h4>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-bold">Título</label>
                <input type="text" name="titulo" class="form-control" value="<?= e($libro['titulo']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Precio ($)</label>
                <input type="number" step="0.01" name="precio" class="form-control" value="<?= e($libro['precio']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Sinopsis</label>
                <textarea name="sinopsis" class="form-control" rows="4"><?= e($libro['sinopsis']) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">URL de la Portada</label>
                <input type="url" name="imagen_portada" class="form-control" value="<?= e($libro['imagen_portada']) ?>" placeholder="https://ejemplo.com/imagen.jpg">
            </div>
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save"></i> Guardar Cambios</button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>