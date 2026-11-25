<?php
include '../config/conexion.php';

// Para que "hoy", "mañana" y los días de retraso se calculen con la hora de México
date_default_timezone_set('America/Mexico_City');

$layout_completo = true;
include '../includes/header.php';

// ---- Sin sesión: pedir que inicie sesión ----
if (!isset($_SESSION['id_usuario'])) {
    ?>
    <section class="slj-auth">
        <div class="container">
            <div class="slj-vacio" style="padding: 0;">
                <div class="slj-vacio-icono" style="background: #fff;"><i class="bi bi-bell-slash"></i></div>
                <h1 class="slj-auth-title">Inicia sesión para ver tus avisos</h1>
                <p class="slj-auth-sub mb-4">Necesitas una cuenta para consultar tus avisos y el estado de tus préstamos.</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="login.php" class="slj-btn slj-btn-dark"><i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión</a>
                    <a href="registro.php" class="slj-btn slj-btn-ghost">Crear cuenta</a>
                </div>
            </div>
        </div>
    </section>
    <?php
    include '../includes/footer.php';
    exit();
}

// ---- Con sesión: préstamos activos del usuario ----
$id_usuario = (int)$_SESSION['id_usuario'];

$stmt = $conexion->prepare("SELECT p.fecha_prestamo, p.fecha_limite, l.titulo
                            FROM prestamos p
                            JOIN libros l ON p.id_libro = l.id_libro
                            WHERE p.id_usuario = ? AND p.estatus != 'devuelto'
                            ORDER BY p.fecha_limite ASC");
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$prestamos = $stmt->get_result();

// Avisos generales (eventos, descuentos, etc.)
$notificaciones = $conexion->query("SELECT * FROM notificaciones ORDER BY fecha DESC");

$hoy = new DateTime('today');

if (!function_exists('dias_txt')) {
    function dias_txt($n) { return $n . ($n == 1 ? ' día' : ' días'); }
}
?>

<section class="slj-page-head">
    <div class="container">
        <h1 class="slj-title"><i class="bi bi-bell-fill"></i> Centro de Notificaciones</h1>
        <p class="slj-sub">Avisos sobre tus préstamos y novedades de la librería.</p>
    </div>
</section>

<section class="pt-5 pb-5 mb-4">
    <div class="container">

        <!-- ===== Avisos de mis préstamos ===== -->
        <h2 class="slj-subtitulo"><i class="bi bi-journal-bookmark"></i> Mis préstamos</h2>
        <div class="row g-4 mb-5">
            <?php if ($prestamos->num_rows > 0): ?>
                <?php while ($p = $prestamos->fetch_assoc()): ?>
                    <?php
                        $limite = new DateTime(date('Y-m-d', strtotime($p['fecha_limite'])));
                        $dias = (int)$hoy->diff($limite)->format('%r%a'); // negativo si ya pasó la fecha
                        $fecha_txt = $limite->format('d/m/Y');
                        $titulo = slj_e($p['titulo']);

                        if ($dias < 0) {
                            $retraso = abs($dias);
                            $multa = $retraso * 10; // misma regla que en Préstamos: $10 por día
                            $tarjeta = 'vencido';
                            $badge = 'vencido';
                            $etiqueta = 'Préstamo vencido';
                            $icono = 'bi-exclamation-octagon-fill';
                            $mensaje = "El préstamo de <strong>$titulo</strong> venció el <strong>$fecha_txt</strong>. "
                                     . "Llevas " . dias_txt($retraso) . " de retraso. "
                                     . "Multa acumulada: <strong>$" . number_format($multa, 2) . "</strong>. Devuélvelo lo antes posible.";
                        } elseif ($dias === 0) {
                            $tarjeta = 'proximo';
                            $badge = 'proximo';
                            $etiqueta = 'Vence hoy';
                            $icono = 'bi-alarm-fill';
                            $mensaje = "El préstamo de <strong>$titulo</strong> vence <strong>hoy</strong> ($fecha_txt). Devuélvelo hoy para evitar multa.";
                        } elseif ($dias === 1) {
                            $tarjeta = 'proximo';
                            $badge = 'proximo';
                            $etiqueta = 'Préstamo próximo a vencer';
                            $icono = 'bi-exclamation-triangle-fill';
                            $mensaje = "Tu préstamo de <strong>$titulo</strong> vence <strong>mañana</strong> ($fecha_txt). Recuerda devolverlo a tiempo.";
                        } else {
                            $tarjeta = '';
                            $badge = 'normal';
                            $etiqueta = 'Préstamo registrado';
                            $icono = 'bi-journal-check';
                            $mensaje = "Solicitaste el libro <strong>$titulo</strong>. Fecha de devolución: <strong>$fecha_txt</strong> (faltan " . dias_txt($dias) . ").";
                        }
                    ?>
                    <div class="col-md-6">
                        <article class="slj-noti <?= $tarjeta ?>">
                            <div class="slj-noti-head">
                                <span class="slj-estado <?= $badge ?>"><i class="bi <?= $icono ?>"></i> <?= $etiqueta ?></span>
                                <small class="slj-noti-fecha"><i class="bi bi-calendar-event"></i> <?= $fecha_txt ?></small>
                            </div>
                            <p><?= $mensaje ?></p>
                        </article>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light text-center mb-0">
                        <i class="bi bi-info-circle"></i> No tienes préstamos activos por el momento.
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- ===== Avisos generales ===== -->
        <h2 class="slj-subtitulo"><i class="bi bi-megaphone"></i> Avisos generales</h2>
        <div class="row g-4">
            <?php if ($notificaciones && $notificaciones->num_rows > 0): ?>
                <?php while ($noti = $notificaciones->fetch_assoc()): ?>
                    <?php
                        if ($noti['tipo'] == 'Evento') { $clase_tipo = 'proximo'; }
                        elseif ($noti['tipo'] == 'Descuento') { $clase_tipo = 'vencido'; }
                        else { $clase_tipo = 'normal'; }
                    ?>
                    <div class="col-md-6">
                        <article class="slj-noti">
                            <div class="slj-noti-head">
                                <span class="slj-estado <?= $clase_tipo ?>"><?= slj_e($noti['tipo']) ?></span>
                                <small class="slj-noti-fecha"><i class="bi bi-clock"></i> <?= date('d/m/Y', strtotime($noti['fecha'])) ?></small>
                            </div>
                            <h3><?= slj_e($noti['titulo']) ?></h3>
                            <p><?= slj_e($noti['mensaje']) ?></p>
                        </article>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light text-center mb-0">
                        <i class="bi bi-info-circle"></i> No hay avisos generales por ahora.
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>