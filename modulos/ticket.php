<?php
include '../config/conexion.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set('America/Mexico_City');

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}
$id_usuario = (int)$_SESSION['id_usuario'];
$es_admin = (($_SESSION['rol'] ?? '') === 'admin');
$id_compra = (int)($_GET['id'] ?? 0);
$recien_comprado = isset($_GET['nuevo']);

// Datos de la compra (solo el dueño o un administrador pueden verla)
$st = $conexion->prepare(
    "SELECT c.id_compra, c.id_usuario, c.total, c.estado, c.fecha, u.nombre, e.direccion, e.codigo_postal
     FROM compras c
     JOIN usuarios u ON u.id_usuario = c.id_usuario
     LEFT JOIN envios e ON e.id_compra = c.id_compra
     WHERE c.id_compra = ?"
);
$st->bind_param("i", $id_compra);
$st->execute();
$compra = $st->get_result()->fetch_assoc();
$st->close();

if (!$compra || (!$es_admin && (int)$compra['id_usuario'] !== $id_usuario)) {
    header("Location: historial_compras.php");
    exit();
}

// Libros comprados: primero el detalle guardado al pagar
$items = [];
$aproximado = false;
try {
    $q = $conexion->prepare("SELECT titulo, precio_unitario, cantidad, subtotal FROM detalle_compra WHERE id_compra = ? ORDER BY id_detalle");
    $q->bind_param("i", $id_compra);
    $q->execute();
    $items = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $q->close();
} catch (Throwable $e) {
    $items = [];
}

// Respaldo para compras anteriores: se reconstruye con el movimiento de inventario
if (empty($items)) {
    try {
        $motivo = "Venta en línea - Folio #" . $id_compra;
        $q = $conexion->prepare(
            "SELECT l.titulo, l.precio AS precio_unitario, m.cantidad, (l.precio * m.cantidad) AS subtotal
             FROM movimientos_inventario m
             JOIN libros l ON l.id_libro = m.id_libro
             WHERE m.motivo = ? AND m.tipo = 'Salida'"
        );
        $q->bind_param("s", $motivo);
        $q->execute();
        $items = $q->get_result()->fetch_all(MYSQLI_ASSOC);
        $q->close();
        $aproximado = !empty($items);
    } catch (Throwable $e) {
        $items = [];
    }
}

$folio = str_pad((string)$compra['id_compra'], 5, '0', STR_PAD_LEFT);
$layout_completo = true;
include '../includes/header.php';
?>
<style>
    .slj-ticket-wrap { max-width: 440px; margin: 0 auto; }
    .slj-ticket {
        background: #fff; color: #111; border: 1px solid #ddd; border-radius: 10px;
        padding: 28px 24px; font-family: 'Courier New', Courier, monospace; font-size: 14px;
        box-shadow: 0 6px 20px rgba(0,0,0,.08);
    }
    .slj-ticket h2 { font-size: 18px; text-align: center; margin: 0 0 2px; letter-spacing: 1px; }
    .slj-ticket .centro { text-align: center; }
    .slj-ticket .linea { border-top: 1px dashed #888; margin: 14px 0; }
    .slj-ticket table { width: 100%; border-collapse: collapse; }
    .slj-ticket th { text-align: left; font-weight: 700; padding-bottom: 6px; }
    .slj-ticket td, .slj-ticket th { vertical-align: top; padding: 3px 0; }
    .slj-ticket .der { text-align: right; white-space: nowrap; padding-left: 8px; }
    .slj-ticket .total { font-size: 17px; font-weight: 700; }
    .slj-ticket .nota { font-size: 12px; color: #555; }
    @media print {
        body * { visibility: hidden; }
        .slj-ticket, .slj-ticket * { visibility: visible; }
        .slj-ticket { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border: 0; }
    }
</style>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-receipt"></i> Comprobante de compra</h1>
        <p class="slj-sub">Guarda o imprime tu ticket como comprobante de lo que compraste.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <?php if ($recien_comprado): ?>
            <div class="alert alert-success text-center slj-ticket-wrap mb-4"><i class="bi bi-check-circle"></i> ¡Compra realizada con éxito!</div>
        <?php endif; ?>

        <div class="slj-ticket-wrap">
            <div class="slj-ticket" id="ticket">
                <h2>LIBRERÍA JACARANDA</h2>
                <div class="centro nota">Sistema de Lectura Jacaranda (SLJ)</div>
                <div class="linea"></div>

                <div>Folio: <strong>#<?= $folio ?></strong></div>
                <div>Fecha: <?= date('d/m/Y H:i', strtotime((string)$compra['fecha'])) ?></div>
                <div>Cliente: <?= htmlspecialchars((string)$compra['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                <div>Estado: <?= htmlspecialchars((string)$compra['estado'], ENT_QUOTES, 'UTF-8') ?></div>

                <div class="linea"></div>

                <table>
                    <thead>
                        <tr><th>Libro</th><th class="der">Cant.</th><th class="der">Importe</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($items)): foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars((string)$it['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                <div class="nota">$<?= number_format((float)$it['precio_unitario'], 2) ?> c/u</div>
                            </td>
                            <td class="der"><?= (int)$it['cantidad'] ?></td>
                            <td class="der">$<?= number_format((float)$it['subtotal'], 2) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="nota">No hay detalle de libros disponible para esta compra.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>

                <div class="linea"></div>

                <table>
                    <tr><td>Envío (Paquetexpress)</td><td class="der">Gratis</td></tr>
                    <tr class="total"><td>TOTAL</td><td class="der">$<?= number_format((float)$compra['total'], 2) ?> MXN</td></tr>
                </table>

                <div class="linea"></div>

                <div class="nota">
                    Enviar a:<br>
                    <?= htmlspecialchars((string)($compra['direccion'] ?? 'Sin dirección registrada'), ENT_QUOTES, 'UTF-8') ?><br>
                    C.P. <?= htmlspecialchars((string)($compra['codigo_postal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                </div>

                <?php if ($aproximado): ?>
                    <div class="nota" style="margin-top:10px;">* Compra anterior: el detalle se calculó con el precio actual del libro.</div>
                <?php endif; ?>

                <div class="linea"></div>
                <div class="centro">¡Gracias por tu compra!</div>
            </div>

            <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                <button type="button" class="slj-btn slj-btn-dark" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir ticket</button>
                <a href="historial_compras.php" class="slj-btn slj-btn-ghost"><i class="bi bi-bag-check"></i> Mis compras</a>
                <a href="catalogo.php" class="slj-btn slj-btn-ghost"><i class="bi bi-journal-bookmark"></i> Seguir comprando</a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
