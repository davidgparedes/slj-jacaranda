<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

$id = intval($_GET['id'] ?? 0);

// Si el formulario fue enviado, actualizamos los datos (consulta preparada, antes de imprimir HTML)
$libro_actualizado = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $sinopsis = trim($_POST['sinopsis'] ?? '');
    $imagen_portada = trim($_POST['imagen_portada'] ?? '');

    // Antes el campo de portada se mostraba pero no se guardaba; ahora sí se actualiza
    $upd = $conexion->prepare("UPDATE libros SET titulo = ?, precio = ?, sinopsis = ?, imagen_portada = ? WHERE id_libro = ?");
    $upd->bind_param("sdssi", $titulo, $precio, $sinopsis, $imagen_portada, $id);
    $libro_actualizado = $upd->execute();
}

$sel = $conexion->prepare("SELECT * FROM libros WHERE id_libro = ?");
$sel->bind_param("i", $id);
$sel->execute();
$libro = $sel->get_result()->fetch_assoc();

$layout_completo = true;
include '../includes/header.php';

if (!$libro): ?>
    <section class="slj-section">
        <div class="container">
            <div class="alert alert-danger text-center">El libro no existe. <a href='panel_admin.php'>Volver al inventario</a></div>
        </div>
    </section>
    <?php
    include '../includes/footer.php';
    exit();
endif;
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-pencil-square"></i> Editar Título Bibliográfico</h1>
        <p class="slj-sub"><?= slj_e($libro['titulo']) ?></p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container" style="max-width: 760px;">

        <?php if ($libro_actualizado): ?>
            <div class='alert alert-success text-center'>Libro actualizado correctamente. <a href='admin_libros.php'>Volver al inventario</a></div>
        <?php endif; ?>

        <div class="slj-checkout-card">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label" for="titulo">Título</label>
                    <input type="text" id="titulo" name="titulo" class="form-control" value="<?= slj_e($libro['titulo']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="precio">Precio ($)</label>
                    <input type="number" step="0.01" id="precio" name="precio" class="form-control" value="<?= slj_e($libro['precio']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sinopsis">Sinopsis</label>
                    <textarea id="sinopsis" name="sinopsis" class="form-control" rows="4"><?= slj_e($libro['sinopsis']) ?></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="imagen_portada">URL de la Portada</label>
                    <input type="url" id="imagen_portada" name="imagen_portada" class="form-control" value="<?= slj_e($libro['imagen_portada']) ?>" placeholder="https://ejemplo.com/imagen.jpg">
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="slj-btn slj-btn-dark"><i class="bi bi-save"></i> Guardar Cambios</button>
                    <a href="admin_libros.php" class="slj-btn slj-btn-ghost">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>