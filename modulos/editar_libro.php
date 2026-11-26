<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

$id = intval($_GET['id'] ?? 0);

// Función corta para consultar el libro actual
function slj_buscar_libro($conexion, $id) {
    $sel = $conexion->prepare("SELECT * FROM libros WHERE id_libro = ?");
    $sel->bind_param("i", $id);
    $sel->execute();
    return $sel->get_result()->fetch_assoc();
}

$libro = slj_buscar_libro($conexion, $id);

// Si el formulario fue enviado, actualizamos los datos (consulta preparada, antes de imprimir HTML)
$libro_actualizado = false;
$mensaje_error = '';
if ($libro && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $editorial = trim($_POST['editorial'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $existencias = (int)($_POST['existencias'] ?? 0);
    $sinopsis = trim($_POST['sinopsis'] ?? '');
    $imagen_portada = trim($_POST['imagen_portada'] ?? '');

    if ($titulo === '' || $autor === '' || $precio < 0 || $existencias < 0) {
        $mensaje_error = 'Revisa los datos: título y autor son obligatorios, y precio y existencias no pueden ser negativos.';
    } else {
        $existencias_antes = (int)$libro['existencias'];

        $conexion->begin_transaction();
        try {
            $upd = $conexion->prepare("UPDATE libros SET titulo = ?, autor = ?, editorial = ?, genero = ?, precio = ?, existencias = ?, sinopsis = ?, imagen_portada = ? WHERE id_libro = ?");
            $upd->bind_param("ssssdissi", $titulo, $autor, $editorial, $genero, $precio, $existencias, $sinopsis, $imagen_portada, $id);
            $upd->execute();
            $conexion->commit();
            $libro_actualizado = true;
        } catch (Throwable $e) {
            $conexion->rollback();
            error_log("Error actualizando libro: " . $e->getMessage());
            $mensaje_error = 'No se pudo guardar el libro. Intenta de nuevo.';
        }

        // Si cambió el stock, se deja registro en el historial de movimientos (Req 15).
        // Si esta bitácora falla, el stock ya quedó guardado y no se interrumpe el flujo.
        $diferencia = $existencias - $existencias_antes;
        if ($libro_actualizado && $diferencia !== 0) {
            try {
                $tipo = $diferencia > 0 ? 'Entrada' : 'Salida';
                $cantidad = abs($diferencia);
                $motivo = 'Ajuste manual por administrador';
                $mov = $conexion->prepare("INSERT INTO movimientos_inventario (id_libro, tipo, cantidad, motivo) VALUES (?, ?, ?, ?)");
                $mov->bind_param("isis", $id, $tipo, $cantidad, $motivo);
                $mov->execute();
            } catch (Throwable $e) {
                error_log("No se pudo registrar el movimiento de inventario: " . $e->getMessage());
            }
        }

        // Volvemos a leer el libro para mostrar los valores ya guardados
        $libro = slj_buscar_libro($conexion, $id);
    }
}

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
        <?php if ($mensaje_error !== ''): ?>
            <div class="alert alert-danger text-center"><?= slj_e($mensaje_error) ?></div>
        <?php endif; ?>

        <div class="slj-checkout-card">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label" for="titulo">Título</label>
                    <input type="text" id="titulo" name="titulo" class="form-control" value="<?= slj_e($libro['titulo']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="autor">Autor</label>
                    <input type="text" id="autor" name="autor" class="form-control" value="<?= slj_e($libro['autor'] ?? '') ?>" required>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <label class="form-label" for="editorial">Editorial</label>
                        <input type="text" id="editorial" name="editorial" class="form-control" value="<?= slj_e($libro['editorial'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="genero">Género</label>
                        <input type="text" id="genero" name="genero" class="form-control" value="<?= slj_e($libro['genero'] ?? '') ?>">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <label class="form-label" for="precio">Precio ($)</label>
                        <input type="number" step="0.01" min="0" id="precio" name="precio" class="form-control" value="<?= slj_e($libro['precio']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="existencias">Existencias</label>
                        <input type="number" min="0" id="existencias" name="existencias" class="form-control" value="<?= (int)$libro['existencias'] ?>" required>
                        <div class="form-text">Escribe el total de piezas que hay ahora. Para reabastecer, suma las nuevas a las actuales.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sinopsis">Sinopsis</label>
                    <textarea id="sinopsis" name="sinopsis" class="form-control" rows="4"><?= slj_e($libro['sinopsis'] ?? '') ?></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="imagen_portada">URL de la Portada</label>
                    <input type="url" id="imagen_portada" name="imagen_portada" class="form-control" value="<?= slj_e($libro['imagen_portada'] ?? '') ?>" placeholder="https://ejemplo.com/imagen.jpg">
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