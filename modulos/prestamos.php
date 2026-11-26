<?php
include '../config/conexion.php';

// Misma zona horaria que Avisos, para que "vencido" coincida en ambas pantallas
date_default_timezone_set('America/Mexico_City');

// La sesión se inicia antes de validar, para poder redirigir sin haber impreso HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validamos que exista una sesión activa
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

$layout_completo = true;
include '../includes/header.php';

$id_usuario_sesion = (int)$_SESSION['id_usuario'];

// Consultamos los datos del usuario logueado con SELECT * para evitar errores de columnas no existentes
$query_usuario = $conexion->query("SELECT * FROM usuarios WHERE id_usuario = $id_usuario_sesion");
$datos_sesion = $query_usuario ? ($query_usuario->fetch_assoc() ?: []) : [];

// Detectamos el rol desde la sesión o desde las posibles columnas (rol, tipo, tipo_usuario)
$rol = $_SESSION['rol'] ?? $_SESSION['tipo'] ?? $datos_sesion['rol'] ?? $datos_sesion['tipo'] ?? $datos_sesion['tipo_usuario'] ?? '';
$es_admin = (strtolower($rol) === 'admin' || strtolower($rol) === 'administrador' || $rol == 1);

$nombre_usuario = $_SESSION['nombre'] ?? $datos_sesion['nombre'] ?? 'Usuario';

// Consultas para llenar las opciones del formulario
if ($es_admin) {
    // Si es ADMIN, cargamos a TODOS los usuarios para el select
    $usuarios = $conexion->query("SELECT id_usuario, nombre FROM usuarios");
}
$libros = $conexion->query("SELECT id_libro, titulo FROM libros WHERE existencias > 0");

// Consulta para mostrar los préstamos actuales
if ($es_admin) {
    // El ADMIN ve todos los préstamos que no se han devuelto
    $sql_prestamos = "SELECT p.id_prestamo, p.id_libro, u.nombre AS usuario, l.titulo AS libro, p.fecha_limite, p.estatus
                      FROM prestamos p
                      JOIN usuarios u ON p.id_usuario = u.id_usuario
                      JOIN libros l ON p.id_libro = l.id_libro
                      WHERE p.estatus != 'devuelto' ORDER BY p.fecha_limite ASC";
} else {
    // El CLIENTE solo ve SUS préstamos que no se han devuelto
    $sql_prestamos = "SELECT p.id_prestamo, p.id_libro, u.nombre AS usuario, l.titulo AS libro, p.fecha_limite, p.estatus
                      FROM prestamos p
                      JOIN usuarios u ON p.id_usuario = u.id_usuario
                      JOIN libros l ON p.id_libro = l.id_libro
                      WHERE p.estatus != 'devuelto' AND p.id_usuario = $id_usuario_sesion ORDER BY p.fecha_limite ASC";
}

$prestamos = $conexion->query($sql_prestamos);
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-clock-history"></i> Gestión de Préstamos y Multas</h1>
        <p class="slj-sub">Registra préstamos, revisa fechas límite y devuelve libros. Cada día de retraso genera una multa de $10.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'prestadook'): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> Préstamo registrado y descontado del inventario. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'devueltook'): ?>
            <div class="alert alert-info alert-dismissible fade show"><i class="bi bi-arrow-return-left"></i> Libro devuelto al inventario exitosamente. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'sinstock'): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-octagon"></i> Ese libro ya no tiene existencias disponibles. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'datosinvalidos'): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-octagon"></i> Revisa los datos del préstamo: elige usuario, libro y una fecha límite válida. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'errorprestamo'): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-octagon"></i> No se pudo completar la operación. Intenta de nuevo. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Formulario de Nuevo Préstamo -->
            <div class="col-lg-4">
                <h2 class="slj-subtitulo"><i class="bi bi-journal-arrow-up"></i> Registrar Nuevo Préstamo</h2>
                <div class="slj-form-card mb-0">
                    <form action="../acciones/procesar_prestamo.php?accion=prestar" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="id_usuario">Usuario Lector</label>

                            <?php if ($es_admin): ?>
                                <!-- Vista ADMINISTRADOR: Select desplegable con todos los usuarios -->
                                <select id="id_usuario" name="id_usuario" class="form-select" required>
                                    <option value="">Seleccione un usuario...</option>
                                    <?php while ($u = $usuarios->fetch_assoc()): ?>
                                        <option value="<?= (int)$u['id_usuario'] ?>"><?= htmlspecialchars($u['nombre']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            <?php else: ?>
                                <!-- Vista CLIENTE: Campo bloqueado con tu nombre de usuario -->
                                <input type="text" id="id_usuario" class="form-control bg-light text-muted" value="<?= htmlspecialchars($nombre_usuario) ?>" readonly>
                                <input type="hidden" name="id_usuario" value="<?= $id_usuario_sesion ?>">
                            <?php endif; ?>

                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="id_libro">Libro a Prestar</label>
                            <select id="id_libro" name="id_libro" class="form-select" required>
                                <option value="">Seleccione un libro disponible...</option>
                                <?php while ($l = $libros->fetch_assoc()): ?>
                                    <option value="<?= (int)$l['id_libro'] ?>"><?= htmlspecialchars($l['titulo']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-medium" for="fecha_limite">Fecha Límite de Devolución</label>
                            <input type="date" id="fecha_limite" name="fecha_limite" class="form-control" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <button type="submit" class="slj-btn slj-btn-dark slj-btn-block"><i class="bi bi-journal-arrow-up"></i> Registrar Préstamo</button>
                    </form>
                </div>
            </div>

            <!-- Tabla de Préstamos Activos -->
            <div class="col-lg-8">
                <h2 class="slj-subtitulo"><i class="bi bi-hourglass-split"></i> Préstamos Activos en Curso</h2>
                <div class="slj-cart-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Lector</th>
                                    <th>Libro</th>
                                    <th>Fecha Límite</th>
                                    <th>Estatus / Multa</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($prestamos && $prestamos->num_rows > 0): ?>
                                    <?php while ($p = $prestamos->fetch_assoc()): ?>
                                        <?php
                                        $hoy = date('Y-m-d');
                                        $vencido = ($hoy > $p['fecha_limite']);
                                        $dias_retraso = $vencido ? (int)round((strtotime($hoy) - strtotime($p['fecha_limite'])) / (60 * 60 * 24)) : 0;
                                        $multa = $dias_retraso * 10;
                                        ?>
                                        <tr>
                                            <td class="fw-medium"><?= htmlspecialchars($p['usuario']) ?></td>
                                            <td class="text-muted"><?= htmlspecialchars($p['libro']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($p['fecha_limite'])) ?></td>
                                            <td>
                                                <?php if ($vencido): ?>
                                                    <span class="slj-estado vencido"><i class="bi bi-exclamation-octagon-fill"></i> Vencido</span><br>
                                                    <small class="slj-multa">Multa: $<?= number_format($multa, 2) ?></small>
                                                <?php else: ?>
                                                    <span class="slj-estado normal"><i class="bi bi-check-circle"></i> En tiempo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="../acciones/procesar_prestamo.php?accion=devolver&amp;id=<?= (int)$p['id_prestamo'] ?>&amp;libro=<?= (int)$p['id_libro'] ?>" class="slj-btn slj-btn-ghost slj-btn-sm">
                                                    Devolver
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted"><i class="bi bi-info-circle fs-4 d-block mb-2"></i> No hay libros prestados actualmente.</td></tr>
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