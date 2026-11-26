<?php
include '../config/conexion.php';

// La sesión se inicia antes de validar, para poder redirigir sin haber impreso HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

$layout_completo = true;
include '../includes/header.php';

$id_usuario = (int)$_SESSION['id_usuario'];
$query = $conexion->query("SELECT * FROM compras WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-bag-check"></i> Mi Historial de Compras</h1>
        <p class="slj-sub">Consulta tus pedidos anteriores y su estado.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <div class="slj-cart-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="px-4">Folio</th>
                            <th>Fecha</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($query && $query->num_rows > 0): ?>
                            <?php while ($compra = $query->fetch_assoc()): ?>
                                <?php $cancelada = stripos((string)$compra['estado'], 'cancel') !== false; ?>
                                <tr>
                                    <td class="px-4 fw-medium">#<?= str_pad($compra['id_compra'], 5, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($compra['fecha'])) ?></td>
                                    <td class="fw-medium">$<?= number_format($compra['total'], 2) ?></td>
                                    <td><span class="slj-estado <?= $cancelada ? 'vencido' : 'proximo' ?>"><?= htmlspecialchars($compra['estado']) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center py-5 text-muted">No tienes compras registradas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>