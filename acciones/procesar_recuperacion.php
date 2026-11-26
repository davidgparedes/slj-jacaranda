<?php
include '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../modulos/recuperar.php");
    exit();
}

$correo = trim($_POST['correo'] ?? '');

// Verificar si el correo existe (consulta preparada)
$check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
$check->bind_param("s", $correo);
$check->execute();
$check->store_result();
$existe = $check->num_rows > 0;
$check->close();

if (!$existe) {
    // Si no existe el correo, regresar con error
    header("Location: ../modulos/recuperar.php?msg=no_existe");
    exit();
}

// Generar una contraseña temporal aleatoria (ej: jaca_a7f3c9) con números aleatorios seguros
$nueva_password = "jaca_" . bin2hex(random_bytes(3));
$password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);

// Actualizar la contraseña en la base de datos (se guarda con hash)
$upd = $conexion->prepare("UPDATE usuarios SET password = ? WHERE correo = ?");
$upd->bind_param("ss", $password_hash, $correo);
$upd->execute();

// Mostrar mensaje de éxito (Simulación de envío de correo)
$layout_completo = true;
include '../includes/header.php';
?>
<section class="slj-auth">
    <div class="container">
        <div class="slj-auth-card text-center">
            <div class="slj-auth-head">
                <div class="slj-brand-mark"><i class="bi bi-check-circle-fill"></i></div>
                <h1 class="slj-auth-title">¡Contraseña Restablecida!</h1>
                <p class="slj-auth-sub">Tu nueva contraseña temporal es:</p>
            </div>
            <div class="slj-form-card" style="font-size: 28px; font-weight: 500; letter-spacing: -0.5px;">
                <?= htmlspecialchars($nueva_password) ?>
            </div>
            <p class="text-muted small">Usa esta contraseña para iniciar sesión y luego ve a 'Mi Perfil' para cambiarla por una que recuerdes.</p>
            <a href="../modulos/login.php" class="slj-btn slj-btn-dark slj-btn-block mt-3">Ir a Iniciar Sesión</a>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>