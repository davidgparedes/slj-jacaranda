<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

$layout_completo = true;
include '../includes/header.php';

$query = "SELECT id_usuario, nombre, correo, rol FROM usuarios ORDER BY id_usuario DESC";
$resultado = $conexion->query($query);
$total = $resultado ? $resultado->num_rows : 0;
?>

<section class="slj-page-head">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 class="slj-title"><i class="bi bi-people-fill"></i> Usuarios Registrados</h1>
                <p class="slj-sub">Consulta las cuentas del sistema y sus roles.</p>
            </div>
            <span class="slj-pill-info"><i class="bi bi-people"></i> Total: <?= $total ?></span>
        </div>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <div class="slj-cart-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="px-4">ID</th>
                            <th>Nombre Completo</th>
                            <th>Correo Electrónico</th>
                            <th>Rol</th>
                            <th class="px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total > 0): ?>
                            <?php while ($usuario = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4 fw-medium"><?= (int)$usuario['id_usuario'] ?></td>
                                    <td><?= htmlspecialchars($usuario['nombre']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($usuario['correo']) ?></td>
                                    <td>
                                        <?php if ($usuario['rol'] == 'admin'): ?>
                                            <span class="slj-estado vencido">Administrador</span>
                                        <?php else: ?>
                                            <span class="slj-estado normal">Cliente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 text-center">
                                        <button type="button" class="slj-icon-btn" title="Ver Historial" aria-label="Ver Historial">
                                            <i class="bi bi-journal-text"></i>
                                        </button>
                                        <button type="button" class="slj-icon-btn" title="Suspender Cuenta" aria-label="Suspender Cuenta">
                                            <i class="bi bi-person-x"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No hay usuarios registrados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>