<?php if (empty($layout_completo)): ?>
</div> <!-- Fin del container principal -->
<?php endif; ?>
</main>

<footer class="slj-footer">
    <div class="container">
        <div class="slj-footer-grid">
            <div>
                <a class="slj-brand" href="<?= BASE_URL ?>/index.php">
                    <span class="slj-brand-mark"><i class="bi bi-book-half"></i></span>
                    Librería Jacaranda
                </a>
                <p class="text-muted mt-3 mb-0" style="max-width: 320px; font-size: 14px;">
                    Catálogo digital, compras en línea y préstamos de libros en un solo sistema.
                </p>
            </div>
            <div>
                <h6>Explorar</h6>
                <ul>
                    <li><a href="<?= BASE_URL ?>/modulos/catalogo.php">Catálogo</a></li>
                    <li><a href="<?= BASE_URL ?>/modulos/sugerencias.php">Sugerencias</a></li>
                    <li><a href="<?= BASE_URL ?>/modulos/notificaciones.php">Avisos</a></li>
                </ul>
            </div>
            <div>
                <h6>Mi cuenta</h6>
                <ul>
                    <li><a href="<?= BASE_URL ?>/modulos/prestamos.php">Préstamos</a></li>
                    <li><a href="<?= BASE_URL ?>/modulos/carrito.php">Carrito</a></li>
                    <li><a href="<?= BASE_URL ?>/modulos/historial_compras.php">Mis compras</a></li>
                </ul>
            </div>
        </div>
        <div class="slj-footer-bottom">
            <div>&copy; 2026 Librería Jacaranda - Sistema de Lectura Jacaranda (SLJ)</div>
            <div>Materia: Modelos de Prueba de Software | IPN UPIICSA</div>
        </div>
    </div>
</footer>

<!-- JS de Bootstrap 5 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>