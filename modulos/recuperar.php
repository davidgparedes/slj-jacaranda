<?php
$layout_completo = true;
include '../includes/header.php';
?>

<section class="slj-auth">
    <div class="container">
        <div class="slj-auth-card">
            <div class="slj-auth-head">
                <div class="slj-brand-mark"><i class="bi bi-key"></i></div>
                <h1 class="slj-auth-title">Recuperar Contraseña</h1>
                <p class="slj-auth-sub">Ingresa el correo electrónico con el que te registraste y generaremos una contraseña temporal para ti.</p>
            </div>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'no_existe'): ?>
                <div class="alert alert-danger">No encontramos ninguna cuenta con ese correo.</div>
            <?php endif; ?>

            <form action="../acciones/procesar_recuperacion.php" method="POST">
                <div class="mb-4">
                    <label class="form-label" for="correo">Correo Electrónico</label>
                    <input type="email" id="correo" name="correo" class="form-control" placeholder="tu@correo.com" required>
                </div>
                <button type="submit" class="slj-btn slj-btn-dark slj-btn-block">Restablecer Contraseña</button>

                <div class="slj-auth-foot">
                    <a href="login.php" class="slj-auth-link">Volver al inicio de sesión</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>