<?php
$layout_completo = true;
include '../includes/header.php';
?>

<section class="slj-auth">
    <div class="container">
        <div class="slj-auth-card">
            <div class="slj-auth-head">
                <div class="slj-brand-mark"><i class="bi bi-person-circle"></i></div>
                <h1 class="slj-auth-title">Iniciar Sesión</h1>
                <p class="slj-auth-sub">Entra para comprar, pedir préstamos y ver tus avisos.</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger text-center"><i class="bi bi-exclamation-triangle"></i> Correo o contraseña incorrectos.</div>
            <?php endif; ?>

            <form action="../acciones/procesar_login.php" method="POST">
                <div class="mb-3">
                    <label class="form-label" for="correo">Correo Electrónico</label>
                    <input type="email" id="correo" name="correo" class="form-control" placeholder="ejemplo@correo.com" required>
                </div>
                <div class="mb-2">
                    <label class="form-label" for="password">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <div class="text-end mb-4">
                    <a href="recuperar.php" class="slj-auth-link small">¿Olvidaste tu contraseña?</a>
                </div>
                <button type="submit" class="slj-btn slj-btn-dark slj-btn-block"><i class="bi bi-box-arrow-in-right"></i> Entrar al Sistema</button>

                <div class="slj-auth-foot">
                    <span>¿No tienes cuenta?</span> <a href="registro.php" class="slj-auth-link">Regístrate aquí</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>