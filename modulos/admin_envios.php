<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

// Actualizar el estado del envío si se envió el formulario (antes de imprimir HTML)
$mensaje_ok = false;
$mensaje_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_envio'])) {
    $id_envio = intval($_POST['id_envio']);
    $estado = $_POST['estado_entrega'] ?? '';
    $guia = trim($_POST['guia_reparto'] ?? '');

    $estados_validos = ['Preparando', 'En tránsito', 'Entregado'];
    if (in_array($estado, $estados_validos, true)) {
        $upd = $conexion->prepare("UPDATE envios SET estado_entrega = ?, guia_reparto = ? WHERE id_envio = ?");
        $upd->bind_param("ssi", $estado, $guia, $id_envio);
        $mensaje_ok = $upd->execute();
        if (!$mensaje_ok) {
            error_log("Error actualizando envío: " . $upd->error);
            $mensaje_error = 'No se pudo actualizar el envío. Intenta de nuevo.';
        }
    } else {
        $mensaje_error = 'El estado de entrega no es válido.';
    }
}

$layout_completo = true;
include '../includes/header.php';

$envios = $conexion->query("SELECT e.*, c.fecha, u.nombre FROM envios e JOIN compras c ON e.id_compra = c.id_compra JOIN usuarios u ON c.id_usuario = u.id_usuario ORDER BY c.fecha DESC");
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-truck"></i> Gestión de Envíos y Logística</h1>
        <p class="slj-sub">Captura la guía de rastreo y actualiza el estado de cada pedido.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">

        <?php if ($mensaje_ok): ?>
            <div class='alert alert-success text-center'>Estado del envío actualizado correctamente.</div>
        <?php endif; ?>
        <?php if ($mensaje_error !== ''): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($mensaje_error) ?></div>
        <?php endif; ?>

        <div class="slj-cart-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="px-3">Folio Compra</th>
                            <th>Cliente</th>
                            <th>Dirección</th>
                            <th>Guía (Tracking)</th>
                            <th class="px-3 text-center">Estado y Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($envios && $envios->num_rows > 0): ?>
                            <?php while ($envio = $envios->fetch_assoc()): ?>
                                <?php $id_form = 'envio-' . (int)$envio['id_envio']; ?>
                                <tr>
                                    <td class="px-3 fw-medium">#<?= str_pad($envio['id_compra'], 5, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= htmlspecialchars($envio['nombre']) ?></td>
                                    <td class="small"><?= htmlspecialchars($envio['direccion']) ?> <br> <span class="text-muted">CP: <?= htmlspecialchars($envio['codigo_postal']) ?></span></td>
                                    <td>
                                        <!-- Este campo pertenece al formulario de la última columna (atributo form) -->
                                        <input type="text" name="guia_reparto" form="<?= $id_form ?>" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$envio['guia_reparto']) ?>" placeholder="Nº Guía" aria-label="Número de guía">
                                    </td>
                                    <td class="px-3" style="min-width: 190px;">
                                        <form method="POST" id="<?= $id_form ?>" class="d-grid gap-2">
                                            <input type="hidden" name="id_envio" value="<?= (int)$envio['id_envio'] ?>">
                                            <select name="estado_entrega" class="form-select form-select-sm" aria-label="Estado de entrega">
                                                <option value="Preparando" <?= $envio['estado_entrega'] == 'Preparando' ? 'selected' : '' ?>>Preparando</option>
                                                <option value="En tránsito" <?= $envio['estado_entrega'] == 'En tránsito' ? 'selected' : '' ?>>En tránsito</option>
                                                <option value="Entregado" <?= $envio['estado_entrega'] == 'Entregado' ? 'selected' : '' ?>>Entregado</option>
                                            </select>
                                            <button type="submit" class="slj-btn slj-btn-dark slj-btn-sm slj-btn-block">Actualizar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">Todavía no hay envíos registrados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>