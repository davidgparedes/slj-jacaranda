<?php
include '../config/conexion.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['id_usuario'])) { header("Location: login.php"); exit(); }
$carrito = isset($_SESSION['carrito']) ? $_SESSION['carrito'] : [];
if (empty($carrito)) { header("Location: catalogo.php"); exit(); }

// Errores y valores del intento anterior (PRG). Nunca se conservan tarjeta ni CVV.
$err = $_SESSION['checkout_err'] ?? [];
$old = $_SESSION['checkout_old'] ?? [];
unset($_SESSION['checkout_err'], $_SESSION['checkout_old']);

function ck_old($campo, $old) { return htmlspecialchars((string)($old[$campo] ?? ''), ENT_QUOTES, 'UTF-8'); }
function ck_cls($campo, $err) { return isset($err[$campo]) ? ' is-invalid' : ''; }
function ck_msg($campo, $err) { return htmlspecialchars((string)($err[$campo] ?? ''), ENT_QUOTES, 'UTF-8'); }

$layout_completo = true;
include '../includes/header.php';

// Solo informativo: procesar_pago.php recalcula el total desde la base de datos
$total_pagar = 0;
foreach ($carrito as $item) { $total_pagar += $item['precio'] * $item['cantidad']; }
?>
<section class="slj-page-head"><div class="container"><h1 class="slj-title"><i class="bi bi-credit-card"></i> Finalizar Compra</h1><p class="slj-sub">Revisa tus datos de envío y confirma el pago.</p></div></section>
<section class="pt-5 pb-5 mb-4"><div class="container"><div class="row g-4">
<div class="col-lg-8"><div class="slj-checkout-card">
<?php if (!empty($err)): ?>
    <div class="alert alert-danger"><strong><i class="bi bi-exclamation-octagon"></i> No se procesó el pago. Corrige lo siguiente:</strong><ul class="mb-0 mt-2"><?php foreach ($err as $e): ?><li><?= htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form id="form-checkout" action="../acciones/procesar_pago.php" method="POST" novalidate autocomplete="off">
<h2 class="slj-paso-titulo"><i class="bi bi-geo-alt"></i> 1. Datos de Envío</h2>
<div class="mb-3">
    <label class="form-label" for="direccion">Dirección Completa (Calle, Número, Colonia)</label>
    <input type="text" id="direccion" name="direccion" class="form-control<?= ck_cls('direccion', $err) ?>" required minlength="8" maxlength="40" placeholder="Ej. Av. Reforma 123, Col. Centro" data-validar value="<?= ck_old('direccion', $old) ?>">
    <div class="invalid-feedback"><?= ck_msg('direccion', $err) ?></div>
    <div class="form-text">Mínimo 2 palabras (calle y colonia) y un número. Signos permitidos: . , # - / (8 a 40 caracteres).</div>
</div>
<div class="mb-5">
    <label class="form-label" for="codigo_postal">Código Postal</label>
    <input type="text" id="codigo_postal" name="codigo_postal" class="form-control<?= ck_cls('codigo_postal', $err) ?>" pattern="\d{5}" maxlength="5" inputmode="numeric" autocomplete="postal-code" placeholder="Ej. 73089" required data-validar value="<?= ck_old('codigo_postal', $old) ?>">
    <div class="invalid-feedback"><?= ck_msg('codigo_postal', $err) ?></div>
</div>
<h2 class="slj-paso-titulo"><i class="bi bi-wallet2"></i> 2. Método de Pago</h2>
<div class="alert alert-info" id="caja-tarjetas-prueba" role="note">
    <strong><i class="bi bi-info-circle"></i> Modo de pruebas:</strong> no se realiza ningún cargo real. Usa una de estas tarjetas de prueba (la expiración puede ser cualquier mes actual o futuro, ej. 12/30).
    <div class="table-responsive mt-2">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Tarjeta</th><th>Número</th><th>Expiración</th><th>CVV</th><th></th></tr></thead>
            <tbody>
                <tr>
                    <td>Visa (prueba)</td><td><code>4111111111111111</code></td><td>Cualquier fecha futura</td><td><code>123</code></td>
                    <td><button type="button" class="slj-btn slj-btn-ghost slj-btn-sm btn-tarjeta-prueba" data-numero="4111111111111111" data-cvv="123"><i class="bi bi-magic"></i> Usar</button></td>
                </tr>
                <tr>
                    <td>Mastercard (prueba)</td><td><code>5555555555554444</code></td><td>Cualquier fecha futura</td><td><code>1234</code></td>
                    <td><button type="button" class="slj-btn slj-btn-ghost slj-btn-sm btn-tarjeta-prueba" data-numero="5555555555554444" data-cvv="1234"><i class="bi bi-magic"></i> Usar</button></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="form-text mt-2">Para probar los errores: <code>1234567890123456</code> (secuencia obvia), <code>1111111111111111</code> (repetida), expiración <code>01/20</code> (vencida) o CVV vacío.</div>
</div>
<div class="row mb-3">
    <div class="col-12 mb-3">
        <label class="form-label" for="tarjeta">Número de Tarjeta</label>
        <input type="text" id="tarjeta" name="tarjeta" class="form-control<?= ck_cls('tarjeta', $err) ?>" pattern="\d{16}" maxlength="16" minlength="16" inputmode="numeric" autocomplete="off" placeholder="16 dígitos, sin espacios" required data-validar>
        <div class="invalid-feedback"><?= ck_msg('tarjeta', $err) ?></div>
    </div>
    <div class="col-6">
        <label class="form-label" for="expiracion">Fecha de Expiración</label>
        <input type="text" id="expiracion" name="expiracion" class="form-control<?= ck_cls('expiracion', $err) ?>" maxlength="5" inputmode="numeric" autocomplete="off" placeholder="MM/AA" required data-validar value="<?= ck_old('expiracion', $old) ?>">
        <div class="invalid-feedback"><?= ck_msg('expiracion', $err) ?></div>
    </div>
    <div class="col-6">
        <label class="form-label" for="cvv">CVV</label>
        <input type="password" id="cvv" name="cvv" class="form-control<?= ck_cls('cvv', $err) ?>" pattern="\d{3,4}" maxlength="4" minlength="3" inputmode="numeric" autocomplete="off" placeholder="123" required data-validar>
        <div class="invalid-feedback"><?= ck_msg('cvv', $err) ?></div>
    </div>
</div>
<button type="submit" class="slj-btn slj-btn-violet slj-btn-block mt-4"><i class="bi bi-lock-fill"></i> Pagar Seguro y Confirmar Pedido</button>
</form>
</div></div>
<div class="col-lg-4"><div class="slj-resumen slj-sticky"><h2>Resumen</h2><div class="slj-resumen-fila mb-2"><span>Subtotal</span><strong>$<?= number_format($total_pagar, 2) ?></strong></div><div class="slj-resumen-fila"><span>Envío (Paquetexpress)</span><strong>Gratis</strong></div><hr><div class="slj-resumen-fila"><span>Total</span></div><div class="slj-resumen-total">$<?= number_format($total_pagar, 2) ?></div></div></div>
</div></div></section>
<script>
(function () {
    var form = document.getElementById('form-checkout');
    var campos = Array.prototype.slice.call(form.querySelectorAll('[data-validar]'));

    function repetitivo(s) {
        var t = s.replace(/\s+/g, '').toLowerCase();
        if (t === '') return false;
        if (/(.)\1{3,}/u.test(t)) return true;
        var chars = Array.from(t);
        return chars.length >= 6 && new Set(chars).size <= 2;
    }
    function tarjetaObvia(d) {
        if (/^(\d)\1+$/.test(d) || /^(\d{1,8})\1+$/.test(d)) return true;
        var asc = true, desc = true, i, dif;
        for (i = 1; i < d.length; i++) {
            dif = (parseInt(d[i], 10) - parseInt(d[i - 1], 10) + 10) % 10;
            if (dif !== 1) asc = false;
            if (dif !== 9) desc = false;
        }
        return asc || desc;
    }

    var reglas = {
        direccion: function (v) {
            v = v.trim().replace(/\s+/g, ' ');
            if (v === '') return 'La dirección es obligatoria.';
            if (v.length < 8 || v.length > 40) return 'La dirección debe tener entre 8 y 40 caracteres.';
            if (!/^[\p{L}\d .,#\-\/]+$/u.test(v)) return 'Dirección no válida: solo letras, números y los signos . , # - /';
            var palabras = v.match(/\p{L}{2,}/gu) || [];
            if (palabras.length < 2) return 'Dirección no válida: no uses valores como 11111111; escribe calle y colonia (al menos 2 palabras de letras).';
            if (!/\d/.test(v)) return 'Dirección no válida: incluye al menos un número (número exterior).';
            if (palabras.some(function (p) { return repetitivo(p); })) return 'Dirección no válida: no uses letras repetidas como aaaa.';
            if ((v.match(/\d+/g) || []).some(function (n) { return n.length >= 4 && /^(\d)\1+$/.test(n); })) return 'Dirección no válida: el número no puede ser una repetición como 1111.';
            return '';
        },
        codigo_postal: function (v) {
            v = v.trim();
            if (v === '') return 'El código postal es obligatorio.';
            if (!/^\d{5}$/.test(v) || /^(\d)\1{4}$/.test(v)) return 'El código postal debe tener exactamente 5 números válidos (ej. 73089).';
            return '';
        },
        tarjeta: function (v) {
            v = v.trim();
            if (v === '') return 'El número de tarjeta es obligatorio.';
            if (!/^\d{16}$/.test(v)) return 'El número de tarjeta debe tener exactamente 16 números.';
            if (tarjetaObvia(v)) return 'Número de tarjeta no válido: no se aceptan secuencias repetidas u obvias.';
            return '';
        },
        expiracion: function (v) {
            v = v.trim();
            if (v === '') return 'La fecha de expiración es obligatoria.';
            var m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(v);
            if (!m) return 'Usa el formato MM/AA con un mes válido (01 a 12). Ej. 12/28.';
            var hoy = new Date(), anio = 2000 + parseInt(m[2], 10), mes = parseInt(m[1], 10);
            if (anio < hoy.getFullYear() || (anio === hoy.getFullYear() && mes < hoy.getMonth() + 1)) return 'La tarjeta está vencida: la fecha debe ser el mes actual o posterior.';
            return '';
        },
        cvv: function (v) {
            v = v.trim();
            if (v === '') return 'El CVV es obligatorio: escribe los 3 o 4 números del reverso de tu tarjeta.';
            if (!/^\d{3,4}$/.test(v)) return 'El CVV debe tener 3 o 4 números, sin letras ni símbolos.';
            return '';
        }
    };

    function validar(campo) {
        var regla = reglas[campo.id];
        var msg = regla ? regla(campo.value) : '';
        campo.setCustomValidity(msg);
        var fb = campo.parentNode.querySelector('.invalid-feedback');
        campo.classList.remove('is-invalid', 'is-valid');
        if (fb) fb.textContent = msg;
        if (msg) { campo.classList.add('is-invalid'); }
        else if (campo.value.trim() !== '') { campo.classList.add('is-valid'); }
        return msg === '';
    }

    // Botones "Usar" de las tarjetas de prueba: llenan los 3 campos de pago con una expiración siempre vigente
    Array.prototype.forEach.call(document.querySelectorAll('.btn-tarjeta-prueba'), function (btn) {
        btn.addEventListener('click', function () {
            var hoy = new Date();
            var mm = ('0' + (hoy.getMonth() + 1)).slice(-2);
            var aa = ('0' + ((hoy.getFullYear() + 3) % 100)).slice(-2);
            document.getElementById('tarjeta').value = btn.dataset.numero;
            document.getElementById('expiracion').value = mm + '/' + aa;
            document.getElementById('cvv').value = btn.dataset.cvv;
            ['tarjeta', 'expiracion', 'cvv'].forEach(function (id) { validar(document.getElementById(id)); });
            document.getElementById('cvv').focus();
        });
    });

    // Formato mientras se escribe
    ['codigo_postal', 'tarjeta', 'cvv'].forEach(function (id) {
        var c = document.getElementById(id);
        c.addEventListener('input', function () { c.value = c.value.replace(/[^0-9]/g, ''); });
    });
    var exp = document.getElementById('expiracion');
    exp.addEventListener('input', function () {
        var val = exp.value.replace(/[^0-9]/g, '');
        if (val.length > 2) val = val.substring(0, 2) + '/' + val.substring(2, 4);
        exp.value = val;
    });

    campos.forEach(function (campo) {
        campo.addEventListener('blur', function () { validar(campo); });
        campo.addEventListener('change', function () { validar(campo); });
        campo.addEventListener('input', function () { validar(campo); });
    });

    form.addEventListener('submit', function (e) {
        var primero = null;
        campos.forEach(function (c) { if (!validar(c) && !primero) primero = c; });
        if (primero) { e.preventDefault(); primero.focus(); }
    });
})();
</script>
<?php include '../includes/footer.php'; ?>
