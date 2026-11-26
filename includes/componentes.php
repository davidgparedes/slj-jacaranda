<?php
// Componentes reutilizables del Sistema de Lectura Jacaranda.
// Se incluye automáticamente desde includes/header.php.

if (!defined('BASE_URL')) {
    define('BASE_URL', '/slj-jacaranda');
}

// Escapa texto para imprimirlo de forma segura en HTML
if (!function_exists('slj_e')) {
    function slj_e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Protege una página de administración.
 * Llamar ANTES de incluir header.php (inicia la sesión y redirige si hace falta).
 * - Sin sesión: manda a login.
 * - Con sesión pero sin rol admin: manda al catálogo.
 */
if (!function_exists('slj_requiere_admin')) {
    function slj_requiere_admin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['id_usuario'])) {
            header('Location: ' . BASE_URL . '/modulos/login.php');
            exit();
        }
        if (($_SESSION['rol'] ?? '') != 'admin') {
            header('Location: ' . BASE_URL . '/modulos/catalogo.php');
            exit();
        }
    }
}

/**
 * Imprime la tarjeta de un libro.
 *
 * @param array  $libro            Fila de la tabla libros
 * @param array  $favoritos        IDs de libros favoritos del usuario actual
 * @param string $origen           Valor de "origen" para toggle_favorito.php
 * @param bool   $mostrar_favorito Si es false no se dibuja el corazón
 * @param string $texto_carrito    Texto del botón de carrito
 * @param string $texto_detalle    Texto del botón que lleva a la ficha del libro
 */
if (!function_exists('slj_tarjeta_libro')) {
    function slj_tarjeta_libro(array $libro, array $favoritos = [], string $origen = 'catalogo', bool $mostrar_favorito = true, string $texto_carrito = 'Agregar al Carrito', string $texto_detalle = 'Ver Detalle') {
        $id        = (int)$libro['id_libro'];
        $stock     = (int)($libro['existencias'] ?? 0);
        $formato   = strtolower((string)($libro['formato'] ?? ''));
        $es_pdf    = strpos($formato, 'pdf') !== false;
        $es_epub   = strpos($formato, 'digital') !== false || strpos($formato, 'epub') !== false;
        $es_fav    = in_array($id, $favoritos);
        $portada   = trim((string)($libro['imagen_portada'] ?? ''));
        $logueado  = isset($_SESSION['id_usuario']);
        $url_libro = BASE_URL . '/modulos/detalle_libro.php?id=' . $id;
        $url_fav   = BASE_URL . '/acciones/toggle_favorito.php?id=' . $id . '&amp;origen=' . urlencode($origen);
        $url_carro = BASE_URL . '/acciones/procesar_compra.php?accion=agregar&amp;id=' . $id;
        ?>
        <article class="slj-libro">
            <div class="slj-libro-cover">
                <?php if ($es_pdf || $es_epub): ?>
                    <div class="slj-libro-tags">
                        <?php if ($es_pdf): ?><span class="slj-tag">PDF</span><?php endif; ?>
                        <?php if ($es_epub): ?><span class="slj-tag">EPUB</span><?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($mostrar_favorito && $logueado): ?>
                    <a href="<?= $url_fav ?>" class="slj-fav <?= $es_fav ? 'activo' : '' ?>"
                       title="<?= $es_fav ? 'Quitar de Favoritos' : 'Agregar a Favoritos' ?>"
                       aria-label="<?= $es_fav ? 'Quitar de Favoritos' : 'Agregar a Favoritos' ?>">
                        <i class="bi <?= $es_fav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                    </a>
                <?php endif; ?>

                <?php if ($portada !== ''): ?>
                    <img src="<?= slj_e($portada) ?>" alt="Portada de <?= slj_e($libro['titulo']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="slj-cover-vacia">
                        <i class="bi bi-book"></i>
                        <span><?= slj_e($libro['titulo']) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="slj-libro-body">
                <?php if (!empty($libro['genero'])): ?>
                    <div class="slj-libro-genero"><?= slj_e($libro['genero']) ?></div>
                <?php endif; ?>

                <h3 class="slj-libro-titulo">
                    <a href="<?= $url_libro ?>" class="stretched-link" title="Ver detalle de <?= slj_e($libro['titulo']) ?>"><?= slj_e($libro['titulo']) ?></a>
                </h3>
                <div class="slj-libro-autor"><?= slj_e($libro['autor'] ?? '') ?></div>

                <?php if ($stock === 0): ?>
                    <div class="slj-stock agotado">Agotado</div>
                <?php elseif ($stock <= 5): ?>
                    <div class="slj-stock bajo">¡Últimas <?= $stock ?> piezas!</div>
                <?php else: ?>
                    <div class="slj-stock">Disponible: <?= $stock ?></div>
                <?php endif; ?>

                <div class="slj-libro-compra">
                    <div class="slj-precio">$<?= number_format((float)$libro['precio'], 2) ?></div>
                    <div class="slj-libro-acciones">
                        <a href="<?= $url_libro ?>" class="slj-btn slj-btn-ghost slj-btn-sm slj-btn-block">
                            <i class="bi bi-eye"></i> <?= slj_e($texto_detalle) ?>
                        </a>
                        <?php if ($stock > 0): ?>
                            <a href="<?= $url_carro ?>" class="slj-btn slj-btn-violet slj-btn-sm slj-btn-block">
                                <i class="bi bi-cart-plus"></i> <?= slj_e($texto_carrito) ?>
                            </a>
                        <?php else: ?>
                            <span class="slj-btn slj-btn-sm slj-btn-block" aria-disabled="true">
                                <i class="bi bi-cart-x"></i> Sin existencias
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </article>
        <?php
    }
}