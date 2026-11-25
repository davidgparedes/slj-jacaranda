<?php
$layout_completo = true;
include '../includes/header.php';
$error_registro = $_GET['error'] ?? '';
?>

<section class="slj-auth">
    <div class="container">
        <div class="slj-auth-card ancho">
            <div class="slj-auth-head">
                <div class="slj-brand-mark"><i class="bi bi-person-plus-fill"></i></div>
                <h1 class="slj-auth-title">Crear Cuenta Nueva</h1>
                <p class="slj-auth-sub">Únete a la Librería Jacaranda</p>
            </div>

            <?php if ($error_registro == 'correo'): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> Ese correo ya está registrado. Intenta con otro.</div>
            <?php endif; ?>
            <?php if ($error_registro == 'password'): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> La contraseña debe tener al menos 8 caracteres.</div>
            <?php endif; ?>
            <?php if ($error_registro == 'datos'): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> Revisa que el nombre y el correo sean válidos.</div>
            <?php endif; ?>

            <form action="../acciones/procesar_registro.php" method="POST">
                <div class="mb-3">
                    <label class="form-label" for="nombre">Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" placeholder="Ej. Juan Pérez" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="correo">Correo Electrónico</label>
                    <input type="email" id="correo" name="correo" class="form-control" placeholder="tu@correo.com" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Mínimo 8 caracteres" minlength="8" required>
                    <div class="form-text">Debe tener al menos 8 caracteres.</div>
                </div>
                <button type="submit" class="slj-btn slj-btn-dark slj-btn-block">Registrarme</button>

                <div class="slj-auth-foot">
                    <span>¿Ya tienes cuenta?</span> <a href="login.php" class="slj-auth-link">Inicia Sesión aquí</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>