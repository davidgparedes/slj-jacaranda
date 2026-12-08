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
$id_usuario = (int)$_SESSION['id_usuario'];

// Procesar nueva solicitud (antes de imprimir HTML)
$mensaje_ok = false;
$mensaje_error = '';
$motivo_old = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_compra = intval($_POST['id_compra'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $motivo_old = $motivo;

    // Motivo alfanumérico: letras, números y . , ; : - ; de 10 a 255 caracteres, con al menos una letra
    if (!preg_match('/^(?=.*\p{L})[\p{L}\d .,;:\-\r\n]{10,255}$/u', $motivo)) {
        $mensaje_error = 'El motivo no es válido. Usa solo letras, números y los signos . , ; : - (mínimo 10 y máximo 255 caracteres, con al menos una letra).';
    } else {
        // La compra debe pertenecer al usuario que hace la solicitud
        $chk = $conexion->prepare("SELECT id_compra FROM compras WHERE id_compra = ? AND id_usuario = ?");
        $chk->bind_param("ii", $id_compra, $id_usuario);
        $chk->execute();
        $compra_valida = $chk->get_result()->num_rows > 0;

        if ($compra_valida) {
            $ins = $conexion->prepare("INSERT INTO garantias (id_compra, id_usuario, motivo) VALUES (?, ?, ?)");
            $ins->bind_param("iis", $id_compra, $id_usuario, $motivo);
            $mensaje_ok = $ins->execute();
            if ($mensaje_ok) {
                $motivo_old = '';
            } else {
                error_log("Error registrando garantía: " . $ins->error);
                $mensaje_error = 'No se pudo registrar la solicitud. Intenta de nuevo.';
            }
        } else {
            $mensaje_error = 'Selecciona una compra tuya para la solicitud.';
        }
    }
}

$layout_completo = true;
include '../includes/header.php';

// Obtener compras del usuario para el formulario
$compras = $conexion->query("SELECT id_compra, fecha FROM compras WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
// Obtener historial de garantías
$garantias = $conexion->query("SELECT * FROM garantias WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-shield-exclamation"></i> Devoluciones y Garantías</h1>
        <p class="slj-sub">Reporta un defecto de tu compra y da seguimiento a tus solicitudes.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">

        <?php if ($mensaje_ok): ?>
            <div class='alert alert-success text-center'>Solicitud de garantía enviada correctamente. Folio generado.</div>
        <?php endif; ?>
        <?php if ($mensaje_error !== ''): ?>
            <div class="alert alert-danger text-center"><i class="bi bi-exclamation-octagon"></i> <?= htmlspecialchars($mensaje_error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <h2 class="slj-subtitulo"><i class="bi bi-shield-exclamation"></i> Solicitar Garantía</h2>
                <div class="slj-form-card mb-0">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="id_compra">Selecciona la Compra</label>
                            <select id="id_compra" name="id_compra" class="form-select" required>
                                <option value="">Elige un folio...</option>
                                <?php while ($compras && $c = $compras->fetch_assoc()): ?>
                                    <option value="<?= (int)$c['id_compra'] ?>">Folio #<?= str_pad($c['id_compra'], 5, '0', STR_PAD_LEFT) ?> - <?= date('d/m/Y', strtotime($c['fecha'])) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-medium" for="motivo">Motivo del defecto</label>
                            <textarea id="motivo" name="motivo" class="form-control" rows="3" maxlength="255" placeholder="Ej. Paginas en blanco, pasta desprendida" required><?= htmlspecialchars($motivo_old, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="form-text">Solo letras, números y los signos . , ; : - (mínimo 10 caracteres).</div>
                        </div>
                        <button type="submit" class="slj-btn slj-btn-dark slj-btn-block"><i class="bi bi-send"></i> Enviar Solicitud</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <h2 class="slj-subtitulo"><i class="bi bi-list-check"></i> Mis Solicitudes</h2>
                <div class="slj-cart-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Folio Garantía</th>
                                    <th>Compra</th>
                                    <th>Motivo</th>
                                    <th>Estado</th>
                                    <th>Comprobante</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($garantias && $garantias->num_rows > 0): ?>
                                    <?php while ($g = $garantias->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-medium">GAR-<?= (int)$g['id_garantia'] ?></td>
                                            <td>#<?= str_pad($g['id_compra'], 5, '0', STR_PAD_LEFT) ?></td>
                                            <td class="small text-muted"><?= htmlspecialchars($g['motivo']) ?></td>
                                            <td>
                                                <?php if ($g['estado'] == 'Pendiente'): ?>
                                                    <span class="slj-estado normal">Pendiente</span>
                                                <?php elseif ($g['estado'] == 'Aprobada'): ?>
                                                    <span class="slj-estado proximo">Aprobada</span>
                                                <?php else: ?>
                                                    <span class="slj-estado vencido">Rechazada</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($g['estado'] == 'Aprobada'): ?>
                                                    <button class="slj-btn slj-btn-ghost slj-btn-sm" type="button"><i class="bi bi-file-pdf"></i> PDF</button>
                                                <?php else: ?>
                                                    <span class="text-muted small">No disponible</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">Aún no tienes solicitudes de garantía.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Validación del motivo en el navegador (el textarea no admite el atributo "pattern") -->
<script>
var motivo = document.getElementById('motivo');
var patronMotivo = /^(?=.*[A-Za-zÁÉÍÓÚÜÑáéíóúüñ])[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9 .,;:\-\r\n]{10,255}$/;
function validarMotivo() {
    var v = motivo.value.trim();
    motivo.setCustomValidity(
        patronMotivo.test(v) ? '' : 'Usa solo letras, números y los signos . , ; : - (mínimo 10 caracteres, con al menos una letra).'
    );
}
motivo.addEventListener('input', validarMotivo);
validarMotivo();
</script>

<?php include '../includes/footer.php'; ?>