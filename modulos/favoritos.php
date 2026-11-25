<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

$layout_completo = true;
include '../includes/header.php';

$id_usuario = (int)$_SESSION['id_usuario'];
$query = "SELECT l.* FROM libros l JOIN favoritos f ON l.id_libro = f.id_libro WHERE f.id_usuario = $id_usuario ORDER BY f.fecha_agregado DESC";
$resultado = $conexion->query($query);

// Todos los libros de esta página son favoritos del usuario
$libros = [];
$ids_favoritos = [];
while ($resultado && $fila = $resultado->fetch_assoc()) {
    $libros[] = $fila;
    $ids_favoritos[] = (int)$fila['id_libro'];
}
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-heart-fill"></i> Mis Libros Favoritos</h1>
        <?php if (!empty($libros)): ?>
            <p class="slj-sub"><?= count($libros) ?> <?= count($libros) === 1 ? 'libro guardado' : 'libros guardados' ?> para después.</p>
        <?php endif; ?>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <?php if (!empty($libros)): ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
                <?php foreach ($libros as $libro): ?>
                    <div class="col">
                        <?php slj_tarjeta_libro($libro, $ids_favoritos, 'favoritos', true, 'Al Carrito'); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="slj-vacio">
                <div class="slj-vacio-icono"><i class="bi bi-heart"></i></div>
                <h3>Aún no tienes libros en tu lista de favoritos.</h3>
                <p class="text-muted">Toca el corazón de cualquier libro del catálogo para guardarlo aquí.</p>
                <a href="catalogo.php" class="slj-btn slj-btn-violet mt-2">Explora el catálogo</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>