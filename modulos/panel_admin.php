<?php
require_once '../includes/componentes.php';
slj_requiere_admin();

include '../config/conexion.php';

$layout_completo = true;
include '../includes/header.php';

$errores_libro = $_SESSION['libro_errores'] ?? [];
$old = $_SESSION['libro_old'] ?? [];
unset($_SESSION['libro_errores'], $_SESSION['libro_old']);

// Lista cerrada de géneros (debe ser idéntica a la de acciones/guardar_libro.php)
$generos = [
    'Ficción', 'Ciencia Ficción', 'Fantasía', 'Misterio / Suspenso', 'Romance',
    'Terror / Horror', 'Novela Histórica', 'Clásicos', 'Poesía', 'Drama',
    'Ensayo', 'Biografía', 'Aventura', 'Infantil / Juvenil', 'Otro'
];

function old_libro($campo, $old) {
    return htmlspecialchars((string)($old[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
}
function clase_err($campo, $errores) {
    return isset($errores[$campo]) ? ' is-invalid' : '';
}
function msg_err($campo, $errores) {
    return htmlspecialchars((string)($errores[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
}

$buscar_admin = isset($_GET['buscar_admin']) ? trim($_GET['buscar_admin']) : '';

if ($buscar_admin != '') {
    $like = '%' . $buscar_admin . '%';
    $stmt = $conexion->prepare("SELECT * FROM libros WHERE titulo LIKE ? OR autor LIKE ? OR isbn LIKE ? ORDER BY id_libro DESC");
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conexion->query("SELECT * FROM libros ORDER BY id_libro DESC");
}

$stats = ['titulos' => 0, 'ejemplares' => 0, 'bajos' => 0];
if ($r = $conexion->query("SELECT COUNT(*) AS titulos, COALESCE(SUM(existencias), 0) AS ejemplares, COALESCE(SUM(existencias <= 5), 0) AS bajos FROM libros")) {
    $stats = $r->fetch_assoc();
}

// Solicitudes de devolución y garantía de los clientes
$pendientes_gar = 0;
if ($rp = $conexion->query("SELECT COUNT(*) FROM garantias WHERE estado = 'Pendiente'")) {
    $pendientes_gar = (int)$rp->fetch_row()[0];
}
$sql_sol = "SELECT g.id_garantia, g.id_compra, g.motivo, g.estado, g.fecha, u.nombre, c.total, %s AS libros
            FROM garantias g
            JOIN usuarios u ON u.id_usuario = g.id_usuario
            LEFT JOIN compras c ON c.id_compra = g.id_compra
            ORDER BY (g.estado = 'Pendiente') DESC, g.fecha DESC";
try {
    // Con el detalle de libros de la compra (tabla detalle_compra)
    $solicitudes = $conexion->query(sprintf($sql_sol, "(SELECT GROUP_CONCAT(CONCAT(d.cantidad, ' x ', d.titulo) SEPARATOR ', ') FROM detalle_compra d WHERE d.id_compra = g.id_compra)"));
} catch (Throwable $e) {
    // Si todavía no existe detalle_compra, la sección funciona sin la lista de libros
    $solicitudes = $conexion->query(sprintf($sql_sol, "NULL"));
}
?>
<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-speedometer2"></i> Panel de Administración - Inventario</h1>
        <p class="slj-sub">Registra libros, controla existencias y entra a usuarios y envíos.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a href="admin_usuarios.php" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-people"></i> Gestión de Usuarios</a>
            <a href="admin_envios.php" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-truck"></i> Gestión de Envíos</a>
            <a href="#solicitudes-devolucion" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-arrow-return-left"></i> Devoluciones y Garantías<?php if ($pendientes_gar > 0): ?> <span class="badge bg-danger"><?= $pendientes_gar ?></span><?php endif; ?></a>
        </div>
        <div class="slj-stats" style="margin-top: 32px; padding-bottom: 8px;">
            <div><div class="slj-stat-num"><?= (int)$stats['titulos'] ?></div><div class="slj-stat-label">Títulos registrados</div></div>
            <div><div class="slj-stat-num"><?= (int)$stats['ejemplares'] ?></div><div class="slj-stat-label">Ejemplares en inventario</div></div>
            <div><div class="slj-stat-num"><?= (int)$stats['bajos'] ?></div><div class="slj-stat-label">Títulos con 5 piezas o menos</div></div>
        </div>
    </div>
</section>
<section class="pt-5 pb-5 mb-4">
    <div class="container">
        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="bi bi-check-circle"></i> Libro guardado correctamente en el catálogo.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg_gar'])): ?>
            <?php if ($_GET['msg_gar'] === 'aprobada'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="bi bi-check-circle"></i> Solicitud aprobada. Recuerda hacer la devolución al cliente.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
            <?php elseif ($_GET['msg_gar'] === 'rechazada'): ?>
                <div class="alert alert-secondary alert-dismissible fade show" role="alert"><i class="bi bi-x-circle"></i> Solicitud rechazada.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
            <?php else: ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="bi bi-exclamation-triangle"></i> No se pudo actualizar la solicitud (puede que ya estuviera resuelta).<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($errores_libro)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong><i class="bi bi-exclamation-octagon"></i> No se guardó el libro. Corrige lo siguiente:</strong><ul class="mb-0 mt-2"><?php foreach ($errores_libro as $err): ?><li><?= htmlspecialchars((string)$err, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <h2 class="slj-subtitulo"><i class="bi bi-journal-plus"></i> Registrar Nuevo Libro</h2>
                <div class="slj-form-card mb-0">
                    <form id="form-libro" action="../acciones/guardar_libro.php" method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="isbn">ISBN</label>
                            <input type="text" id="isbn" name="isbn" class="form-control<?= clase_err('isbn', $errores_libro) ?>" required maxlength="17" inputmode="text" autocomplete="off" placeholder="978-8432212925" title="ISBN-10 o ISBN-13 válido, con o sin guiones." data-validar value="<?= old_libro('isbn', $old) ?>">
                            <div class="invalid-feedback"><?= msg_err('isbn', $errores_libro) ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="titulo">Título</label>
                            <input type="text" id="titulo" name="titulo" class="form-control<?= clase_err('titulo', $errores_libro) ?>" required maxlength="100" title="Letras, números ocasionales y puntuación habitual de títulos." data-validar value="<?= old_libro('titulo', $old) ?>">
                            <div class="invalid-feedback"><?= msg_err('titulo', $errores_libro) ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="autor">Autor</label>
                            <input type="text" id="autor" name="autor" class="form-control<?= clase_err('autor', $errores_libro) ?>" required maxlength="100" title="Nombre y apellidos: solo letras y espacios." data-validar value="<?= old_libro('autor', $old) ?>">
                            <div class="invalid-feedback"><?= msg_err('autor', $errores_libro) ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="imagen_portada">URL de la Portada</label>
                            <input type="url" id="imagen_portada" name="imagen_portada" class="form-control<?= clase_err('imagen_portada', $errores_libro) ?>" maxlength="255" placeholder="https://ejemplo.com/imagen.jpg" data-validar value="<?= old_libro('imagen_portada', $old) ?>">
                            <div class="invalid-feedback"><?= msg_err('imagen_portada', $errores_libro) ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-medium" for="editorial">Editorial</label>
                                <input type="text" id="editorial" name="editorial" class="form-control<?= clase_err('editorial', $errores_libro) ?>" maxlength="100" title="Letras y números, nunca solo dígitos." data-validar value="<?= old_libro('editorial', $old) ?>">
                                <div class="invalid-feedback"><?= msg_err('editorial', $errores_libro) ?></div>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-medium" for="genero">Género</label>
                                <select id="genero" name="genero" class="form-select<?= clase_err('genero', $errores_libro) ?>" required data-validar>
                                    <option value="">Selecciona...</option>
                                    <?php foreach ($generos as $g): ?>
                                        <option value="<?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?>"<?= (($old['genero'] ?? '') === $g) ? ' selected' : '' ?>><?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"><?= msg_err('genero', $errores_libro) ?></div>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="form-label fw-medium" for="precio">Precio ($)</label>
                                <input type="number" step="0.01" min="0.01" max="999999.99" id="precio" name="precio" class="form-control<?= clase_err('precio', $errores_libro) ?>" required title="Debe ser un número positivo mayor a 0." data-validar data-msg="Datos incorrectos: el precio solo acepta cantidades positivas mayores a 0." value="<?= old_libro('precio', $old) ?>">
                                <div class="invalid-feedback"><?= msg_err('precio', $errores_libro) ?></div>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-medium" for="existencias">Existencias</label>
                                <input type="number" step="1" min="0" max="100000" id="existencias" name="existencias" class="form-control<?= clase_err('existencias', $errores_libro) ?>" required title="Debe ser un número entero de 0 en adelante." data-validar data-msg="Datos incorrectos: las existencias solo aceptan números enteros de 0 en adelante." value="<?= old_libro('existencias', $old) ?>">
                                <div class="invalid-feedback"><?= msg_err('existencias', $errores_libro) ?></div>
                            </div>
                        </div>
                        <button type="submit" class="slj-btn slj-btn-dark slj-btn-block"><i class="bi bi-save"></i> Guardar Libro</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <h2 class="slj-subtitulo mb-0"><i class="bi bi-box-seam"></i> Inventario Actual</h2>
                    <form action="panel_admin.php" method="GET" class="d-flex gap-2" style="min-width: 280px;" role="search">
                        <input type="text" name="buscar_admin" class="form-control form-control-sm" placeholder="Buscar ISBN, título o autor..." value="<?= htmlspecialchars($buscar_admin, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar en el inventario">
                        <button type="submit" class="slj-btn slj-btn-dark slj-btn-sm" title="Buscar"><i class="bi bi-search"></i></button>
                        <?php if ($buscar_admin != ''): ?><a href="panel_admin.php" class="slj-btn slj-btn-ghost slj-btn-sm" title="Limpiar búsqueda"><i class="bi bi-x-circle"></i></a><?php endif; ?>
                    </form>
                </div>
                <div class="slj-cart-card"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th class="px-3">ISBN</th><th>Título</th><th>Autor</th><th>Precio</th><th>Stock</th><th>Acciones</th></tr></thead><tbody>
                <?php if ($resultado && $resultado->num_rows > 0): while ($libro = $resultado->fetch_assoc()): ?>
                    <tr><td class="px-3"><?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?></td><td class="fw-medium"><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-muted"><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></td><td>$<?= number_format($libro['precio'], 2) ?></td><td><span class="slj-estado <?= ($libro['existencias'] <= 5) ? 'vencido' : 'normal' ?>"><?= (int)$libro['existencias'] ?></span></td><td><div class="d-flex flex-wrap gap-1"><a href="editar_libro.php?id=<?= (int)$libro['id_libro'] ?>" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-pencil-square"></i> Editar</a><a href="../acciones/eliminar_libro.php?id=<?= (int)$libro['id_libro'] ?>" class="slj-btn slj-btn-ghost slj-btn-sm" onclick="return confirm('¿Estás seguro de que deseas eliminar este libro del inventario?');"><i class="bi bi-trash"></i> Eliminar</a></div></td></tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No se encontraron libros en el inventario.</td></tr>
                <?php endif; ?>
                </tbody></table></div></div>
            </div>
        </div>

        <div id="solicitudes-devolucion" class="mt-5 pt-4 border-top">
            <div class="mb-3">
                <h2 class="slj-subtitulo mb-1"><i class="bi bi-arrow-return-left"></i> Solicitudes de Devolución y Garantía</h2>
                <p class="text-muted small mb-0">Aquí llegan las solicitudes de los clientes. Apruébalas o recházalas; si apruebas, devuelves el dinero o el libro al cliente. Pendientes: <strong><?= $pendientes_gar ?></strong></p>
            </div>
            <div class="slj-cart-card"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th class="px-3">Folio</th><th>Cliente</th><th>Compra</th><th>Libros de la compra</th><th>Motivo</th><th>Fecha</th><th>Estado / Acción</th></tr></thead><tbody>
            <?php if ($solicitudes && $solicitudes->num_rows > 0): while ($s = $solicitudes->fetch_assoc()): ?>
                <tr>
                    <td class="px-3 fw-medium">GAR-<?= (int)$s['id_garantia'] ?></td>
                    <td><?= htmlspecialchars((string)$s['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>#<?= str_pad((string)$s['id_compra'], 5, '0', STR_PAD_LEFT) ?><br><small class="text-muted">Total: $<?= number_format((float)($s['total'] ?? 0), 2) ?></small></td>
                    <td class="small"><?= $s['libros'] !== null && $s['libros'] !== '' ? htmlspecialchars((string)$s['libros'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">Sin detalle</span>' ?></td>
                    <td class="small text-muted"><?= htmlspecialchars((string)$s['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="small"><?= $s['fecha'] ? date('d/m/Y H:i', strtotime($s['fecha'])) : '-' ?></td>
                    <td>
                        <?php if ($s['estado'] === 'Pendiente'): ?>
                            <div class="d-flex flex-wrap gap-1">
                                <form action="../acciones/resolver_garantia.php" method="POST" class="m-0" onsubmit="return confirm('¿Aprobar esta solicitud? Después deberás devolver al cliente.');">
                                    <input type="hidden" name="id_garantia" value="<?= (int)$s['id_garantia'] ?>">
                                    <input type="hidden" name="decision" value="Aprobada">
                                    <button type="submit" class="slj-btn slj-btn-dark slj-btn-sm"><i class="bi bi-check-lg"></i> Aprobar</button>
                                </form>
                                <form action="../acciones/resolver_garantia.php" method="POST" class="m-0" onsubmit="return confirm('¿Rechazar esta solicitud?');">
                                    <input type="hidden" name="id_garantia" value="<?= (int)$s['id_garantia'] ?>">
                                    <input type="hidden" name="decision" value="Rechazada">
                                    <button type="submit" class="slj-btn slj-btn-ghost slj-btn-sm"><i class="bi bi-x-lg"></i> Rechazar</button>
                                </form>
                            </div>
                        <?php elseif ($s['estado'] === 'Aprobada'): ?>
                            <span class="slj-estado proximo">Aprobada</span><br><small class="text-muted">Devolver al cliente</small>
                        <?php else: ?>
                            <span class="slj-estado vencido">Rechazada</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="7" class="text-center py-5 text-muted">Aún no hay solicitudes de devolución o garantía.</td></tr>
            <?php endif; ?>
            </tbody></table></div></div>
        </div>
    </div>
</section>
<script>
(function () {
    var GENEROS = <?= json_encode($generos, JSON_UNESCAPED_UNICODE) ?>;
    var form = document.getElementById('form-libro');
    var campos = Array.prototype.slice.call(form.querySelectorAll('[data-validar]'));

    function limpiar(s) { return s.trim().replace(/\s+/g, ' '); }

    // Detecta cadenas repetitivas: aaaa, 1111, abababab...
    function repetitivo(s) {
        var t = s.replace(/\s+/g, '').toLowerCase();
        if (t === '') return false;
        if (/(.)\1{3,}/u.test(t)) return true;
        var chars = Array.from(t);
        return chars.length >= 6 && new Set(chars).size <= 2;
    }

    // ISBN-10 o ISBN-13 con dígito verificador, con o sin guiones
    function isbnValido(v) {
        v = v.trim();
        if (!/^[0-9Xx]+(-[0-9Xx]+){0,4}$/.test(v)) return false;
        var d = v.replace(/-/g, '').toUpperCase(), i, s = 0;
        if (/^(\d)\1+$/.test(d)) return false;
        if (/^\d{9}[\dX]$/.test(d)) {
            for (i = 0; i < 10; i++) s += (10 - i) * (d[i] === 'X' ? 10 : parseInt(d[i], 10));
            return s % 11 === 0;
        }
        if (/^\d{13}$/.test(d)) {
            if (!/^97[89]/.test(d)) return false;
            for (i = 0; i < 12; i++) s += parseInt(d[i], 10) * (i % 2 ? 3 : 1);
            return (10 - (s % 10)) % 10 === parseInt(d[12], 10);
        }
        return false;
    }

    function urlValida(v) {
        if (!/^https?:\/\/\S+$/i.test(v)) return false;
        try {
            var u = new URL(v);
            return (u.protocol === 'http:' || u.protocol === 'https:') && (u.hostname.indexOf('.') > 0 || u.hostname === 'localhost');
        } catch (e) { return false; }
    }

    var reglas = {
        isbn: function (v) {
            if (v.trim() === '') return 'El ISBN es obligatorio.';
            return isbnValido(v) ? '' : 'ISBN no válido: escribe un ISBN-10 o ISBN-13 real, con o sin guiones (ej. 978-8432212925).';
        },
        titulo: function (v) {
            v = limpiar(v);
            if (v === '') return 'El título es obligatorio.';
            if (v.length > 100) return 'El título no puede pasar de 100 caracteres.';
            if (!/^[\p{L}\d .,;:!?¿¡\-'"()&\/]+$/u.test(v)) return 'Título no válido: usa letras (con acentos y ñ), números ocasionales y la puntuación habitual de títulos.';
            if (!/\p{L}/u.test(v)) {
                if (/^\d{2,4}$/.test(v) && !/^(\d)\1+$/.test(v)) return '';
                return 'Título no válido: no puede ser solo números ni números repetidos como 111111.';
            }
            if (repetitivo(v)) return 'Título no válido: no uses caracteres repetidos como aaaa o 1111.';
            return '';
        },
        autor: function (v) {
            v = limpiar(v);
            if (v === '') return 'El autor es obligatorio.';
            if (v.length > 100) return 'El autor no puede pasar de 100 caracteres.';
            if (!/^\p{L}+( \p{L}+)+$/u.test(v)) return 'Autor no válido: escribe nombre y apellido usando solo letras (con acentos, diéresis y ñ) y espacios, sin números ni símbolos.';
            if (repetitivo(v)) return 'Autor no válido: no uses letras repetidas como aaaa.';
            return '';
        },
        imagen_portada: function (v) {
            v = v.trim();
            if (v === '') return '';
            return urlValida(v) && v.length <= 255 ? '' : 'Escribe una URL válida que empiece con http:// o https://';
        },
        editorial: function (v) {
            v = limpiar(v);
            if (v === '') return '';
            if (v.length < 2 || v.length > 100) return 'La editorial debe tener entre 2 y 100 caracteres.';
            if (!/^[\p{L}\d .,&'\-]+$/u.test(v)) return 'Editorial no válida: usa letras y números (también . , & \' -).';
            if (!/\p{L}/u.test(v) || repetitivo(v)) return 'Editorial no válida: combina letras y números, nunca solo dígitos ni repetidos como 1111.';
            return '';
        },
        genero: function (v) {
            return GENEROS.indexOf(v) !== -1 ? '' : 'Selecciona un género de la lista.';
        },
        precio: function (v, campo) {
            v = v.trim();
            if (v === '') return 'El precio es obligatorio.';
            if (!/^\d{1,6}(\.\d{1,2})?$/.test(v) || parseFloat(v) <= 0) return campo.dataset.msg + ' Solo se ponen cantidades positivas (máximo 2 decimales).';
            return '';
        },
        existencias: function (v, campo) {
            v = v.trim();
            if (v === '') return 'Las existencias son obligatorias.';
            if (!/^\d+$/.test(v) || parseInt(v, 10) > 100000) return campo.dataset.msg + ' No se aceptan negativos ni decimales (máximo 100000).';
            return '';
        }
    };

    function mensaje(campo) {
        if (campo.validity.badInput) return campo.dataset.msg || 'Valor no válido.';
        var regla = reglas[campo.id];
        return regla ? regla(campo.value, campo) : '';
    }

    function pintar(campo, msg) {
        var fb = campo.parentNode.querySelector('.invalid-feedback');
        campo.classList.remove('is-invalid', 'is-valid');
        if (fb) fb.textContent = msg;
        if (msg) { campo.classList.add('is-invalid'); }
        else if (campo.value.trim() !== '') { campo.classList.add('is-valid'); }
    }

    function validar(campo) {
        var msg = mensaje(campo);
        campo.setCustomValidity(msg);
        pintar(campo, msg);
        return msg === '';
    }

    function avisar(campo, texto) {
        var fb = campo.parentNode.querySelector('.invalid-feedback');
        campo.classList.remove('is-valid');
        campo.classList.add('is-invalid');
        if (fb) fb.textContent = texto;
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

    function soloPositivos(campo, permitirDecimal) {
        if (!campo) return;
        campo.addEventListener('keydown', function (e) {
            var bloqueadas = ['-', '+', 'e', 'E'];
            if (!permitirDecimal) bloqueadas.push('.', ',');
            if (bloqueadas.indexOf(e.key) !== -1) {
                e.preventDefault();
                avisar(campo, permitirDecimal
                    ? 'Datos incorrectos: solo se ponen cantidades positivas (sin signo menos).'
                    : 'Datos incorrectos: solo se ponen números enteros positivos (sin signo menos ni decimales).');
            }
        });
        campo.addEventListener('paste', function (e) {
            var texto = (e.clipboardData || window.clipboardData).getData('text').trim();
            var valido = permitirDecimal ? /^\d*\.?\d*$/ : /^\d+$/;
            if (!valido.test(texto)) {
                e.preventDefault();
                avisar(campo, 'Datos incorrectos: solo se ponen cantidades positivas.');
            }
        });
    }
    soloPositivos(document.getElementById('precio'), true);
    soloPositivos(document.getElementById('existencias'), false);
})();
</script>
<?php include '../includes/footer.php'; ?>
