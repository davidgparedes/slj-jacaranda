<?php
include '../config/conexion.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['id_usuario'])) { header("Location: login.php"); exit(); }
$id_usuario = (int)$_SESSION['id_usuario'];

function slj_limpiar(string $s): string {
    return trim((string)preg_replace('/\s+/u', ' ', $s));
}
function slj_repetitivo(string $s): bool {
    $t = mb_strtolower((string)preg_replace('/\s+/u', '', $s), 'UTF-8');
    if ($t === '') { return false; }
    if (preg_match('/(.)\1{3,}/us', $t)) { return true; }
    $chars = preg_split('//u', $t, -1, PREG_SPLIT_NO_EMPTY);
    return count($chars) >= 6 && count(array_unique($chars)) <= 2;
}
// Devuelve '' si el motivo es válido, o el mensaje de error
function slj_validar_motivo(string $motivo): string {
    if ($motivo === '') { return 'Este campo es obligatorio'; }
    if (!preg_match('/^[\p{L} .,;:?!¿¡\-\'"()]+$/u', $motivo)) {
        return 'El motivo solo puede tener letras (con acentos, diéresis y ñ), espacios y los signos . , ; : ? ! ¿ ¡ - \' " ( ), sin números.';
    }
    if (slj_repetitivo($motivo)) { return 'El motivo no puede tener caracteres repetidos como aaaa.'; }
    preg_match_all('/\p{L}{2,}/u', $motivo, $m);
    $distintas = array_unique(array_map(function ($p) { return mb_strtolower($p, 'UTF-8'); }, $m[0]));
    if (count($distintas) < 2) { return 'Describe un motivo real de al menos 2 palabras (ej. Páginas en blanco).'; }
    $largo = mb_strlen($motivo, 'UTF-8');
    if ($largo < 10 || $largo > 255) { return 'El motivo debe tener entre 10 y 255 caracteres.'; }
    return '';
}

// Mensajes del intento anterior (PRG)
$ok_folio = $_SESSION['garantia_ok'] ?? null;
$err = $_SESSION['garantia_err'] ?? [];
$old = $_SESSION['garantia_old'] ?? [];
unset($_SESSION['garantia_ok'], $_SESSION['garantia_err'], $_SESSION['garantia_old']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_compra = (int)($_POST['id_compra'] ?? 0);
    $motivo_raw = $_POST['motivo'] ?? '';
    $motivo = slj_limpiar(is_string($motivo_raw) ? $motivo_raw : '');
    $errores = [];

    $msg_motivo = slj_validar_motivo($motivo);
    if ($msg_motivo !== '') { $errores['motivo'] = $msg_motivo; }

    if ($id_compra <= 0) {
        $errores['id_compra'] = 'Selecciona una compra tuya para la solicitud.';
    } else {
        $chk = $conexion->prepare("SELECT id_compra FROM compras WHERE id_compra = ? AND id_usuario = ?");
        $chk->bind_param("ii", $id_compra, $id_usuario);
        $chk->execute();
        if ($chk->get_result()->num_rows === 0) { $errores['id_compra'] = 'Selecciona una compra tuya para la solicitud.'; }
        $chk->close();
    }

    if (empty($errores)) {
        $ins = $conexion->prepare("INSERT INTO garantias (id_compra, id_usuario, motivo) VALUES (?, ?, ?)");
        $ins->bind_param("iis", $id_compra, $id_usuario, $motivo);
        if ($ins->execute()) {
            $_SESSION['garantia_ok'] = (int)$conexion->insert_id;
        } else {
            error_log("Error registrando garantía: " . $ins->error);
            $_SESSION['garantia_err'] = ['general' => 'No se pudo registrar la solicitud. Intenta de nuevo.'];
            $_SESSION['garantia_old'] = ['motivo' => $motivo, 'id_compra' => $id_compra];
        }
    } else {
        $_SESSION['garantia_err'] = $errores;
        $_SESSION['garantia_old'] = ['motivo' => $motivo, 'id_compra' => $id_compra];
    }
    header("Location: garantias.php");
    exit();
}

$motivo_old = (string)($old['motivo'] ?? '');
$compra_old = (int)($old['id_compra'] ?? 0);

$layout_completo = true;
include '../includes/header.php';

$st = $conexion->prepare("SELECT id_compra, fecha FROM compras WHERE id_usuario = ? ORDER BY fecha DESC");
$st->bind_param("i", $id_usuario); $st->execute(); $compras = $st->get_result();
$st2 = $conexion->prepare("SELECT * FROM garantias WHERE id_usuario = ? ORDER BY fecha DESC");
$st2->bind_param("i", $id_usuario); $st2->execute(); $garantias = $st2->get_result();
?>
<section class="slj-page-head"><div class="container"><h1 class="slj-title"><i class="bi bi-shield-exclamation"></i> Devoluciones y Garantías</h1><p class="slj-sub">Reporta un defecto de tu compra y da seguimiento a tus solicitudes.</p></div></section>
<section class="pt-5 pb-5 mb-4"><div class="container">
<?php if ($ok_folio !== null): ?><div class="alert alert-success text-center">Solicitud de garantía enviada correctamente. Folio generado: GAR-<?= (int)$ok_folio ?>.</div><?php endif; ?>
<?php if (isset($err['general'])): ?><div class="alert alert-danger text-center"><i class="bi bi-exclamation-octagon"></i> <?= htmlspecialchars($err['general'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<div class="row g-4">
<div class="col-lg-5"><h2 class="slj-subtitulo"><i class="bi bi-shield-exclamation"></i> Solicitar Garantía</h2><div class="slj-form-card mb-0"><form id="form-garantia" method="POST" novalidate>
<div class="mb-3">
    <label class="form-label fw-medium" for="id_compra">Selecciona la Compra</label>
    <select id="id_compra" name="id_compra" class="form-select<?= isset($err['id_compra']) ? ' is-invalid' : '' ?>" required data-validar>
        <option value="">Elige un folio...</option>
        <?php while ($compras && $c = $compras->fetch_assoc()): ?>
            <option value="<?= (int)$c['id_compra'] ?>"<?= ((int)$c['id_compra'] === $compra_old) ? ' selected' : '' ?>>Folio #<?= str_pad($c['id_compra'], 5, '0', STR_PAD_LEFT) ?> - <?= date('d/m/Y', strtotime($c['fecha'])) ?></option>
        <?php endwhile; ?>
    </select>
    <div class="invalid-feedback"><?= htmlspecialchars($err['id_compra'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
</div>
<div class="mb-4">
    <label class="form-label fw-medium" for="motivo">Motivo del defecto</label>
    <textarea id="motivo" name="motivo" class="form-control<?= isset($err['motivo']) ? ' is-invalid' : '' ?>" rows="3" maxlength="255" placeholder="Ej. Páginas en blanco, pasta desprendida" required data-validar><?= htmlspecialchars($motivo_old, ENT_QUOTES, 'UTF-8') ?></textarea>
    <div class="invalid-feedback"><?= htmlspecialchars($err['motivo'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
    <div class="form-text">Solo letras, espacios y signos de puntuación (. , ; : ? ! ¿ ¡ - ' " ( )). Mínimo 2 palabras, de 10 a 255 caracteres, sin números.</div>
</div>
<button type="submit" class="slj-btn slj-btn-dark slj-btn-block"><i class="bi bi-send"></i> Enviar Solicitud</button>
</form></div></div>
<div class="col-lg-7"><h2 class="slj-subtitulo"><i class="bi bi-list-check"></i> Mis Solicitudes</h2><div class="slj-cart-card"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Folio Garantía</th><th>Compra</th><th>Motivo</th><th>Estado</th><th>Comprobante</th></tr></thead><tbody>
<?php if ($garantias && $garantias->num_rows > 0): while ($g = $garantias->fetch_assoc()): ?>
<tr><td class="fw-medium">GAR-<?= (int)$g['id_garantia'] ?></td><td>#<?= str_pad($g['id_compra'], 5, '0', STR_PAD_LEFT) ?></td><td class="small text-muted"><?= htmlspecialchars($g['motivo'], ENT_QUOTES, 'UTF-8') ?></td><td><?php if ($g['estado'] == 'Pendiente'): ?><span class="slj-estado normal">Pendiente</span><?php elseif ($g['estado'] == 'Aprobada'): ?><span class="slj-estado proximo">Aprobada</span><?php else: ?><span class="slj-estado vencido">Rechazada</span><?php endif; ?></td><td><?php if ($g['estado'] == 'Aprobada'): ?><button class="slj-btn slj-btn-ghost slj-btn-sm" type="button"><i class="bi bi-file-pdf"></i> PDF</button><?php else: ?><span class="text-muted small">No disponible</span><?php endif; ?></td></tr>
<?php endwhile; else: ?><tr><td colspan="5" class="text-center py-5 text-muted">Aún no tienes solicitudes de garantía.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
</div></div></section>
<script>
(function () {
    var form = document.getElementById('form-garantia');
    var campos = Array.prototype.slice.call(form.querySelectorAll('[data-validar]'));

    function limpiar(s) { return s.trim().replace(/\s+/g, ' '); }
    function repetitivo(s) {
        var t = s.replace(/\s+/g, '').toLowerCase();
        if (t === '') return false;
        if (/(.)\1{3,}/u.test(t)) return true;
        var chars = Array.from(t);
        return chars.length >= 6 && new Set(chars).size <= 2;
    }

    var reglas = {
        id_compra: function (v) { return v === '' ? 'Selecciona una compra tuya para la solicitud.' : ''; },
        motivo: function (v) {
            v = limpiar(v);
            if (v === '') return 'Este campo es obligatorio';
            if (!/^[\p{L} .,;:?!¿¡\-'"()]+$/u.test(v)) return 'El motivo solo puede tener letras (con acentos, diéresis y ñ), espacios y los signos . , ; : ? ! ¿ ¡ - \' " ( ), sin números.';
            if (repetitivo(v)) return 'El motivo no puede tener caracteres repetidos como aaaa.';
            var distintas = {}, n = 0;
            (v.match(/\p{L}{2,}/gu) || []).forEach(function (p) { p = p.toLowerCase(); if (!distintas[p]) { distintas[p] = true; n++; } });
            if (n < 2) return 'Describe un motivo real de al menos 2 palabras (ej. Páginas en blanco).';
            if (v.length < 10 || v.length > 255) return 'El motivo debe tener entre 10 y 255 caracteres.';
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