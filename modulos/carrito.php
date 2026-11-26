<?php
$layout_completo = true;
include '../includes/header.php';
include '../config/conexion.php';

$carrito = $_SESSION['carrito'] ?? [];
$total_general = 0;
$total_articulos = !empty($carrito) ? array_sum(array_column($carrito, 'cantidad')) : 0;
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-cart3"></i> Mi Carrito de Compras</h1>
        <?php if (!empty($carrito)): ?>
            <p class="slj-sub"><?= (int)$total_articulos ?> <?= $total_articulos == 1 ? 'artículo' : 'artículos' ?> listos para pagar.</p>
        <?php endif; ?>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">

    <?php if (isset($_GET['error']) && $_GET['error'] == 'stock'): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> Algunos libros ya no tienen existencias suficientes. Ajusta las cantidades e intenta de nuevo.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] == 'pago'): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> No se pudo procesar el pago. Intenta de nuevo.</div>
    <?php endif; ?>

    <?php if (!empty($carrito)): ?>
        <div class="row g-4">
            <!-- Tabla de Productos -->
            <div class="col-lg-8">
                <div class="slj-cart-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Libro</th>
                                    <th>Precio</th>
                                    <th style="width: 130px;">Cantidad</th>
                                    <th>Subtotal</th>
                                    <th class="text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($carrito as $id_libro => $item):
                                    $subtotal = $item['precio'] * $item['cantidad'];
                                    $total_general += $subtotal;
                                    $portada = !empty($item['imagen_portada']) ? $item['imagen_portada'] : '';
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="slj-cart-thumb">
                                                    <?php if ($portada !== ''): ?>
                                                        <img src="<?= htmlspecialchars($portada) ?>" alt="Portada">
                                                    <?php else: ?>
                                                        <i class="bi bi-book"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <h6 class="slj-cart-titulo"><?= htmlspecialchars($item['titulo']) ?></h6>
                                                    <small class="slj-cart-autor"><?= htmlspecialchars($item['autor'] ?? 'Autor no disponible') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="fw-medium">$<?= number_format($item['precio'], 2) ?></td>
                                        <td>
                                            <!-- Formulario con cambio automático al modificar el número -->
                                            <form action="../acciones/procesar_compra.php" method="POST" class="d-flex align-items-center">
                                                <input type="hidden" name="accion" value="actualizar">
                                                <input type="hidden" name="id_libro" value="<?= htmlspecialchars($id_libro) ?>">
                                                <input type="number" name="cantidad" value="<?= htmlspecialchars($item['cantidad']) ?>" min="1" max="<?= htmlspecialchars($item['existencias'] ?? 99) ?>" class="form-control form-control-sm slj-qty" aria-label="Cantidad" onchange="this.form.submit()">
                                            </form>
                                        </td>
                                        <td class="fw-medium">$<?= number_format($subtotal, 2) ?></td>
                                        <td class="text-center">
                                            <a href="../acciones/procesar_compra.php?accion=eliminar&amp;id=<?= htmlspecialchars($id_libro) ?>" class="slj-icon-btn" title="Eliminar del carrito" aria-label="Eliminar del carrito">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <a href="catalogo.php" class="slj-btn slj-btn-ghost slj-btn-sm">
                        <i class="bi bi-arrow-left"></i> Seguir Comprando
                    </a>
                    <a href="../acciones/procesar_compra.php?accion=vaciar" class="slj-btn slj-btn-ghost slj-btn-sm" onclick="return confirm('¿Deseas vaciar todo tu carrito?');">
                        <i class="bi bi-trash"></i> Vaciar Carrito
                    </a>
                </div>
            </div>

            <!-- Resumen del Pedido -->
            <div class="col-lg-4">
                <div class="slj-resumen">
                    <h2>Resumen del Pedido</h2>
                    <div class="slj-resumen-fila">
                        <span>Total de Artículos:</span>
                        <strong><?= (int)$total_articulos ?></strong>
                    </div>
                    <hr>
                    <div class="slj-resumen-fila mb-4">
                        <span>Total a Pagar:</span>
                    </div>
                    <div class="slj-resumen-total mb-4">$<?= number_format($total_general, 2) ?> <span style="font-size:14px;color:var(--ash);letter-spacing:0;">MXN</span></div>
                    <a href="checkout.php" class="slj-btn slj-btn-violet slj-btn-block">
                        <i class="bi bi-credit-card"></i> Proceder al Pago
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="slj-vacio">
            <div class="slj-vacio-icono"><i class="bi bi-cart-x"></i></div>
            <h3>Tu carrito está vacío</h3>
            <p class="text-muted">Aún no has agregado ningún libro a tu compra.</p>
            <a href="catalogo.php" class="slj-btn slj-btn-violet mt-2">
                <i class="bi bi-book"></i> Explorar Catálogo
            </a>
        </div>
    <?php endif; ?>

    </div>
</section>

<?php include '../includes/footer.php'; ?>