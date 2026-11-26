<?php
include '../config/conexion.php';

// La sesión se inicia antes de validar, para poder redirigir sin haber impreso HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirigir si no ha iniciado sesión
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

$layout_completo = true;
include '../includes/header.php';

$id_usuario = (int)$_SESSION['id_usuario'];
// Ya no se consulta la contraseña: nunca debe viajar al navegador
$resultado = $conexion->query("SELECT nombre, correo FROM usuarios WHERE id_usuario = $id_usuario");
$datos_usuario = $resultado ? $resultado->fetch_assoc() : null;

if (!$datos_usuario) {
    $datos_usuario = ['nombre' => '', 'correo' => ''];
}
?>

<section class="slj-auth">
    <div class="container">
        <div class="slj-auth-card ancho">
            <div class="slj-auth-head">
                <div class="slj-brand-mark"><i class="bi bi-person-vcard"></i></div>
                <h1 class="slj-auth-title">Mi Perfil</h1>
                <p class="slj-auth-sub">Actualiza tu información personal</p>
            </div>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'actualizado'): ?>
                <div class="alert alert-success"><i class="bi bi-check-circle"></i> Tus datos han sido actualizados correctamente.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error']) && $_GET['error'] == 'password'): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> La contraseña debe tener al menos 8 caracteres.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error']) && $_GET['error'] == 'datos'): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> El nombre no puede quedar vacío.</div>
            <?php endif; ?>

            <form action="../acciones/actualizar_perfil.php" method="POST">
                <div class="mb-3">
                    <label class="form-label" for="nombre">Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" value="<?= htmlspecialchars($datos_usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="correo">Correo Electrónico (No modificable)</label>
                    <input type="email" id="correo" class="form-control bg-light text-muted" value="<?= htmlspecialchars($datos_usuario['correo'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Déjala vacía para conservar la actual" minlength="8" autocomplete="new-password">
                    <div class="form-text">Puedes escribir una nueva contraseña si deseas cambiarla (mínimo 8 caracteres).</div>
                </div>
                <button type="submit" class="slj-btn slj-btn-dark slj-btn-block"><i class="bi bi-save"></i> Guardar Cambios</button>
            </form>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>