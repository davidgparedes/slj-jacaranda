<?php
include '../config/conexion.php';

// La sesión se inicia antes de validar, para poder redirigir sin imprimir HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evitar que entren si no hay sesión o si el carrito está vacío
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}
$carrito = isset($_SESSION['carrito']) ? $_SESSION['carrito'] : [];
if (empty($carrito)) {
    header("Location: catalogo.php");
    exit();
}

$layout_completo = true;
include '../includes/header.php';

// Calcular el total real a cobrar
$total_pagar = 0;
foreach ($carrito as $item) {
    $total_pagar += $item['precio'] * $item['cantidad'];
}
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-credit-card"></i> Finalizar Compra</h1>
        <p class="slj-sub">Revisa tus datos de envío y confirma el pago.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <div class="row g-4">

            <!-- Formulario de Envío y Pago -->
            <div class="col-lg-8">
                <div class="slj-checkout-card">

                    <?php if (isset($_GET['error']) && $_GET['error'] == 'direccion'): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> La dirección no es válida. Usa solo letras, números y los signos . , # - ; debe incluir al menos una letra y un número (calle y número), de 8 a 40 caracteres.</div>
                    <?php endif; ?>
                    <?php if (isset($_GET['error']) && $_GET['error'] == 'cp'): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> El código postal debe contener exactamente 5 números.</div>
                    <?php endif; ?>

                    <form action="../acciones/procesar_pago.php" method="POST">
                        <input type="hidden" name="total" value="<?= $total_pagar ?>">

                        <h2 class="slj-paso-titulo"><i class="bi bi-geo-alt"></i> 1. Datos de Envío</h2>
                        <div class="mb-3">
                            <label class="form-label" for="direccion">Dirección Completa (Calle, Número, Colonia)</label>
                            <!-- Alfanumérica: letras, números y . , # - ; al menos una letra y un número; máximo 40 caracteres -->
                            <input type="text" id="direccion" name="direccion" class="form-control" required minlength="8" maxlength="40"
                                   pattern="(?=.*[A-Za-zÁÉÍÓÚÜÑáéíóúüñ])(?=.*[0-9])[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9 .,#\-]{8,40}"
                                   placeholder="Ej. Av. Reforma 123, Col. Centro"
                                   title="Solo letras, números y los signos . , # - ; debe incluir calle y número (8 a 40 caracteres).">
                            <div class="form-text">Máximo 40 caracteres. Ejemplo: Av. Reforma 123, Col. Centro</div>
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="codigo_postal">Código Postal</label>
                            <!-- Solo permite 5 números -->
                            <input type="text" id="codigo_postal" name="codigo_postal" class="form-control" pattern="\d{5}" maxlength="5" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="Ej. 73089" title="Debe contener exactamente 5 números" required>
                        </div>

                        <h2 class="slj-paso-titulo"><i class="bi bi-wallet2"></i> 2. Método de Pago</h2>
                        <div class="row mb-3">
                            <div class="col-12 mb-3">
                                <label class="form-label" for="tarjeta">Número de Tarjeta</label>
                                <!-- Solo permite 16 números -->
                                <input type="text" id="tarjeta" class="form-control" pattern="\d{16}" maxlength="16" minlength="16" inputmode="numeric" autocomplete="off" oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="1234567890123456" title="Debe contener exactamente 16 números" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="expiracion">Fecha de Expiración</label>
                                <!-- Formato MM/AA automatizado -->
                                <input type="text" id="expiracion" class="form-control" pattern="(0[1-9]|1[0-2])\/[0-9]{2}" maxlength="5" inputmode="numeric" autocomplete="off" oninput="formatearFecha(this)" placeholder="MM/AA" title="Formato MM/AA (Ej. 12/28)" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="cvv">CVV</label>
                                <!-- Solo permite 3 números -->
                                <input type="password" id="cvv" class="form-control" pattern="\d{3}" maxlength="3" minlength="3" inputmode="numeric" autocomplete="off" oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="123" title="Debe contener 3 números" required>
                            </div>
                        </div>

                        <button type="submit" class="slj-btn slj-btn-violet slj-btn-block mt-4">
                            <i class="bi bi-lock-fill"></i> Pagar Seguro y Confirmar Pedido
                        </button>
                    </form>
                </div>
            </div>

            <!-- Resumen de la compra -->
            <div class="col-lg-4">
                <div class="slj-resumen slj-sticky">
                    <h2>Resumen</h2>
                    <div class="slj-resumen-fila mb-2">
                        <span>Subtotal</span>
                        <strong>$<?= number_format($total_pagar, 2) ?></strong>
                    </div>
                    <div class="slj-resumen-fila">
                        <span>Envío (Paquetexpress)</span>
                        <strong>Gratis</strong>
                    </div>
                    <hr>
                    <div class="slj-resumen-fila">
                        <span>Total</span>
                    </div>
                    <div class="slj-resumen-total">$<?= number_format($total_pagar, 2) ?></div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Script para darle formato a la fecha de expiración automáticamente -->
<script>
function formatearFecha(input) {
    var val = input.value.replace(/[^0-9]/g, '');
    if (val.length > 2) {
        val = val.substring(0, 2) + '/' + val.substring(2, 4);
    }
    input.value = val;
}
</script>

<?php include '../includes/footer.php'; ?>