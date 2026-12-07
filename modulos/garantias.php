<?php 
include '../includes/header.php'; 
include '../config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}
$id_usuario = (int)$_SESSION['id_usuario'];

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$motivo_old = '';

// Procesar nueva solicitud
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_compra = intval($_POST['id_compra'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $motivo_old = $motivo;

    // Motivo alfanumérico: letras, números y . , ; : - ; mínimo 10 caracteres y al menos una letra
    if (!preg_match('/^(?=.*\p{L})[\p{L}\d .,;:\-\r\n]{10,255}$/u', $motivo)) {
        echo "<div class='alert alert-danger text-center m-3'><i class='bi bi-exclamation-octagon'></i> El motivo no es válido. Usa solo letras, números y los signos . , ; : - (mínimo 10 y máximo 255 caracteres, con al menos una letra).</div>";
    } else {
        // Verificar que la compra pertenezca al usuario
        $chk = $conexion->prepare("SELECT id_compra FROM compras WHERE id_compra = ? AND id_usuario = ?");
        $chk->bind_param("ii", $id_compra, $id_usuario);
        $chk->execute();
        $chk->store_result();
        $compra_valida = $chk->num_rows > 0;
        $chk->close();

        if (!$compra_valida) {
            echo "<div class='alert alert-danger text-center m-3'><i class='bi bi-exclamation-octagon'></i> La compra seleccionada no es válida.</div>";
        } else {
            $ins = $conexion->prepare("INSERT INTO garantias (id_compra, id_usuario, motivo) VALUES (?, ?, ?)");
            $ins->bind_param("iis", $id_compra, $id_usuario, $motivo);
            $ins->execute();
            $ins->close();
            $motivo_old = '';
            echo "<div class='alert alert-success text-center m-3'>Solicitud de garantía enviada correctamente. Folio generado.</div>";
        }
    }
}

// Obtener compras del usuario para el formulario
$compras = $conexion->query("SELECT id_compra, fecha FROM compras WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
// Obtener historial de garantías
$garantias = $conexion->query("SELECT * FROM garantias WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
?>

<div class="container mt-5 mb-5">
    <div class="row">
        <div class="col-md-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="bi bi-shield-exclamation"></i> Solicitar Garantía</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="fw-bold">Selecciona la Compra</label>
                            <select name="id_compra" class="form-select" required>
                                <option value="">Elige un folio...</option>
                                <?php while($c = $compras->fetch_assoc()): ?>
                                    <option value="<?= $c['id_compra'] ?>">Folio #<?= str_pad($c['id_compra'], 5, '0', STR_PAD_LEFT) ?> - <?= date('d/m/Y', strtotime($c['fecha'])) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">Motivo del defecto</label>
                            <textarea name="motivo" id="motivo" class="form-control" rows="3" maxlength="255" placeholder="Ej. Paginas en blanco, pasta desprendida" required><?= e($motivo_old) ?></textarea>
                            <div class="form-text">Solo letras, números y los signos . , ; : - (mínimo 10 caracteres).</div>
                        </div>
                        <button type="submit" class="btn btn-danger w-100"><i class="bi bi-send"></i> Enviar Solicitud</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <h4 class="text-purple fw-bold mb-3">Mis Solicitudes</h4>
            <div class="table-responsive bg-white shadow-sm rounded p-3">
                <table class="table table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th>Folio Garantía</th>
                            <th>Compra</th>
                            <th>Motivo</th>
                            <th>Estado</th>
                            <th>Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($g = $garantias->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold">GAR-<?= $g['id_garantia'] ?></td>
                                <td>#<?= str_pad($g['id_compra'], 5, '0', STR_PAD_LEFT) ?></td>
                                <td class="small text-muted"><?= e($g['motivo']) ?></td>
                                <td>
                                    <?php if($g['estado'] == 'Pendiente'): ?>
                                        <span class="badge bg-warning text-dark">Pendiente</span>
                                    <?php elseif($g['estado'] == 'Aprobada'): ?>
                                        <span class="badge bg-success">Aprobada</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Rechazada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($g['estado'] == 'Aprobada'): ?>
                                        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-file-pdf"></i> PDF</button>
                                    <?php else: ?>
                                        <span class="text-muted small">No disponible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Validación en el navegador del motivo (el textarea no admite "pattern") -->
<script>
const motivo = document.getElementById('motivo');
const patronMotivo = /^(?=.*[A-Za-zÁÉÍÓÚÜÑáéíóúüñ])[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9 .,;:\-\r\n]{10,255}$/;
function validarMotivo() {
    const v = motivo.value.trim();
    motivo.setCustomValidity(
        patronMotivo.test(v) ? '' : 'Usa solo letras, números y los signos . , ; : - (mínimo 10 caracteres, con al menos una letra).'
    );
}
motivo.addEventListener('input', validarMotivo);
validarMotivo();
</script>

<?php include '../includes/footer.php'; ?><?php 
include '../includes/header.php'; 
include '../config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}
$id_usuario = (int)$_SESSION['id_usuario'];

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$motivo_old = '';

// Procesar nueva solicitud
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_compra = intval($_POST['id_compra'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $motivo_old = $motivo;

    // Motivo alfanumérico: letras, números y . , ; : - ; mínimo 10 caracteres y al menos una letra
    if (!preg_match('/^(?=.*\p{L})[\p{L}\d .,;:\-\r\n]{10,255}$/u', $motivo)) {
        echo "<div class='alert alert-danger text-center m-3'><i class='bi bi-exclamation-octagon'></i> El motivo no es válido. Usa solo letras, números y los signos . , ; : - (mínimo 10 y máximo 255 caracteres, con al menos una letra).</div>";
    } else {
        // Verificar que la compra pertenezca al usuario
        $chk = $conexion->prepare("SELECT id_compra FROM compras WHERE id_compra = ? AND id_usuario = ?");
        $chk->bind_param("ii", $id_compra, $id_usuario);
        $chk->execute();
        $chk->store_result();
        $compra_valida = $chk->num_rows > 0;
        $chk->close();

        if (!$compra_valida) {
            echo "<div class='alert alert-danger text-center m-3'><i class='bi bi-exclamation-octagon'></i> La compra seleccionada no es válida.</div>";
        } else {
            $ins = $conexion->prepare("INSERT INTO garantias (id_compra, id_usuario, motivo) VALUES (?, ?, ?)");
            $ins->bind_param("iis", $id_compra, $id_usuario, $motivo);
            $ins->execute();
            $ins->close();
            $motivo_old = '';
            echo "<div class='alert alert-success text-center m-3'>Solicitud de garantía enviada correctamente. Folio generado.</div>";
        }
    }
}

// Obtener compras del usuario para el formulario
$compras = $conexion->query("SELECT id_compra, fecha FROM compras WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
// Obtener historial de garantías
$garantias = $conexion->query("SELECT * FROM garantias WHERE id_usuario = $id_usuario ORDER BY fecha DESC");
?>

<div class="container mt-5 mb-5">
    <div class="row">
        <div class="col-md-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="bi bi-shield-exclamation"></i> Solicitar Garantía</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="fw-bold">Selecciona la Compra</label>
                            <select name="id_compra" class="form-select" required>
                                <option value="">Elige un folio...</option>
                                <?php while($c = $compras->fetch_assoc()): ?>
                                    <option value="<?= $c['id_compra'] ?>">Folio #<?= str_pad($c['id_compra'], 5, '0', STR_PAD_LEFT) ?> - <?= date('d/m/Y', strtotime($c['fecha'])) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">Motivo del defecto</label>
                            <textarea name="motivo" id="motivo" class="form-control" rows="3" maxlength="255" placeholder="Ej. Paginas en blanco, pasta desprendida" required><?= e($motivo_old) ?></textarea>
                            <div class="form-text">Solo letras, números y los signos . , ; : - (mínimo 10 caracteres).</div>
                        </div>
                        <button type="submit" class="btn btn-danger w-100"><i class="bi bi-send"></i> Enviar Solicitud</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <h4 class="text-purple fw-bold mb-3">Mis Solicitudes</h4>
            <div class="table-responsive bg-white shadow-sm rounded p-3">
                <table class="table table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th>Folio Garantía</th>
                            <th>Compra</th>
                            <th>Motivo</th>
                            <th>Estado</th>
                            <th>Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($g = $garantias->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold">GAR-<?= $g['id_garantia'] ?></td>
                                <td>#<?= str_pad($g['id_compra'], 5, '0', STR_PAD_LEFT) ?></td>
                                <td class="small text-muted"><?= e($g['motivo']) ?></td>
                                <td>
                                    <?php if($g['estado'] == 'Pendiente'): ?>
                                        <span class="badge bg-warning text-dark">Pendiente</span>
                                    <?php elseif($g['estado'] == 'Aprobada'): ?>
                                        <span class="badge bg-success">Aprobada</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Rechazada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($g['estado'] == 'Aprobada'): ?>
                                        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-file-pdf"></i> PDF</button>
                                    <?php else: ?>
                                        <span class="text-muted small">No disponible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Validación en el navegador del motivo (el textarea no admite "pattern") -->
<script>
const motivo = document.getElementById('motivo');
const patronMotivo = /^(?=.*[A-Za-zÁÉÍÓÚÜÑáéíóúüñ])[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9 .,;:\-\r\n]{10,255}$/;
function validarMotivo() {
    const v = motivo.value.trim();
    motivo.setCustomValidity(
        patronMotivo.test(v) ? '' : 'Usa solo letras, números y los signos . , ; : - (mínimo 10 caracteres, con al menos una letra).'
    );
}
motivo.addEventListener('input', validarMotivo);
validarMotivo();
</script>

<?php include '../includes/footer.php'; ?>