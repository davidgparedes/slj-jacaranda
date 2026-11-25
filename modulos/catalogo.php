<?php
include '../config/conexion.php';

// Esta página maneja sus propios contenedores (encabezado a ancho completo)
$layout_completo = true;
include '../includes/header.php';

// Lógica del buscador (Req 8)
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$like = '%' . $busqueda . '%';

// Consulta preparada: el texto buscado NUNCA se concatena al SQL
$stmt = $conexion->prepare("SELECT * FROM libros WHERE titulo LIKE ? OR autor LIKE ? OR genero LIKE ?");
$stmt->bind_param("sss", $like, $like, $like);
$stmt->execute();
$resultado = $stmt->get_result();
$total = $resultado->num_rows;

// Libros que ya tiene en favoritos el usuario actual
$favoritos_usuario = [];
if (isset($_SESSION['id_usuario'])) {
    $id_usu = (int)$_SESSION['id_usuario'];
    $fav_query = $conexion->query("SELECT id_libro FROM favoritos WHERE id_usuario = $id_usu");
    while ($fav_query && $f = $fav_query->fetch_assoc()) {
        $favoritos_usuario[] = (int)$f['id_libro'];
    }
}

// Géneros disponibles para los filtros rápidos
$generos = [];
$qg = $conexion->query("SELECT DISTINCT genero FROM libros WHERE genero IS NOT NULL AND genero <> '' ORDER BY genero");
while ($qg && $g = $qg->fetch_assoc()) {
    $generos[] = $g['genero'];
}
?>

<!-- ===== ENCABEZADO + BUSCADOR ===== -->
<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title">Catálogo de libros</h1>
        <p class="slj-sub">
            <?php if ($busqueda !== ''): ?>
                <?= $total ?> <?= $total === 1 ? 'resultado' : 'resultados' ?> para “<?= slj_e($busqueda) ?>”
            <?php else: ?>
                <?= $total ?> <?= $total === 1 ? 'título' : 'títulos' ?> para comprar o pedir prestados.
            <?php endif; ?>
        </p>

        <!-- Buscador de libros (Req 8) -->
        <form class="slj-search" method="GET" action="catalogo.php" role="search">
            <div class="slj-search-field">
                <i class="bi bi-search"></i>
                <input class="form-control" type="search" name="buscar" placeholder="Buscar por título, autor o género literario..." value="<?= slj_e($busqueda) ?>" aria-label="Buscar libros">
            </div>
            <button class="slj-btn slj-btn-violet" type="submit"><i class="bi bi-search"></i> Buscar</button>
            <?php if ($busqueda !== ''): ?>
                <a href="catalogo.php" class="slj-btn slj-btn-ghost">Limpiar</a>
            <?php endif; ?>
        </form>

        <?php if (!empty($generos)): ?>
            <nav class="slj-chips" aria-label="Filtrar por género">
                <a href="catalogo.php" class="slj-chip <?= $busqueda === '' ? 'active' : '' ?>">Todos</a>
                <?php foreach ($generos as $g): ?>
                    <a href="catalogo.php?buscar=<?= urlencode($g) ?>" class="slj-chip <?= strcasecmp($busqueda, $g) === 0 ? 'active' : '' ?>"><?= slj_e($g) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>

<!-- ===== CUADRÍCULA DE LIBROS ===== -->
<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <?php if ($total > 0): ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
                <?php while ($libro = $resultado->fetch_assoc()): ?>
                    <div class="col">
                        <?php slj_tarjeta_libro($libro, $favoritos_usuario, 'catalogo'); ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="slj-vacio">
                <div class="slj-vacio-icono"><i class="bi bi-search"></i></div>
                <h3>No se encontraron libros que coincidan con tu búsqueda.</h3>
                <p class="text-muted">Prueba con otro título, autor o género, o vuelve a ver todo el catálogo.</p>
                <a href="catalogo.php" class="slj-btn slj-btn-dark mt-2">Ver todo el catálogo</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>