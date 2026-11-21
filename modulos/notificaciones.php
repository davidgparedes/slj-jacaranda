<?php 
include '../config/conexion.php';
include '../includes/header.php'; 

// Para que "hoy", "mañana" y los días de retraso se calculen con la hora de México
date_default_timezone_set('America/Mexico_City');

// ---- Sin sesión: pedir que inicie sesión ----
if (!isset($_SESSION['id_usuario'])) {
    ?>
    <div class="container mt-5 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 text-center p-4">
                    <i class="bi bi-bell-slash display-3 text-warning mb-3"></i>
                    <h4 class="fw-bold text-purple">Inicia sesión para ver tus avisos</h4>
                    <p class="text-muted">Necesitas una cuenta para consultar tus avisos y el estado de tus préstamos.</p>
                    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <a href="login.php" class="btn btn-primary px-4"><i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión</a>
                        <a href="registro.php" class="btn btn-outline-secondary px-4">Crear cuenta</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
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

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function dias_txt($n) { return $n . ($n == 1 ? ' día' : ' días'); }
?>

<div class="container mt-5 mb-5">
    <div class="d-flex align-items-center mb-4">
        <h3 class="text-purple fw-bold mb-0"><i class="bi bi-bell-fill text-warning"></i> Centro de Notificaciones</h3>
    </div>

    <!-- ===== Avisos de mis préstamos ===== -->
    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-journal-bookmark"></i> Mis préstamos</h5>
    <div class="row mb-4">
        <?php if ($prestamos->num_rows > 0): ?>
            <?php while($p = $prestamos->fetch_assoc()): ?>
                <?php
                    $limite = new DateTime(date('Y-m-d', strtotime($p['fecha_limite'])));
                    $dias = (int)$hoy->diff($limite)->format('%r%a'); // negativo si ya pasó la fecha
                    $fecha_txt = $limite->format('d/m/Y');
                    $titulo = e($p['titulo']);

                    if ($dias < 0) {
                        $retraso = abs($dias);
                        $multa = $retraso * 10; // misma regla que en Préstamos: $10 por día
                        $borde = 'border-danger';
                        $badge = 'bg-danger';
                        $etiqueta = 'Préstamo vencido';
                        $icono = 'bi-exclamation-octagon-fill';
                        $mensaje = "El préstamo de <strong>$titulo</strong> venció el <strong>$fecha_txt</strong>. "
                                 . "Llevas " . dias_txt($retraso) . " de retraso. "
                                 . "Multa acumulada: <strong>$" . number_format($multa, 2) . "</strong>. Devuélvelo lo antes posible.";
                    } elseif ($dias === 0) {
                        $borde = 'border-warning';
                        $badge = 'bg-warning text-dark';
                        $etiqueta = 'Vence hoy';
                        $icono = 'bi-alarm-fill';
                        $mensaje = "El préstamo de <strong>$titulo</strong> vence <strong>hoy</strong> ($fecha_txt). Devuélvelo hoy para evitar multa.";
                    } elseif ($dias === 1) {
                        $borde = 'border-warning';
                        $badge = 'bg-warning text-dark';
                        $etiqueta = 'Préstamo próximo a vencer';
                        $icono = 'bi-exclamation-triangle-fill';
                        $mensaje = "Tu préstamo de <strong>$titulo</strong> vence <strong>mañana</strong> ($fecha_txt). Recuerda devolverlo a tiempo.";
                    } else {
                        $borde = '';
                        $badge = 'bg-purple text-white';
                        $etiqueta = 'Préstamo registrado';
                        $icono = 'bi-journal-check';
                        $mensaje = "Solicitaste el libro <strong>$titulo</strong>. Fecha de devolución: <strong>$fecha_txt</strong> (faltan " . dias_txt($dias) . ").";
                    }
                ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm border-0 h-100 border-start border-4 <?= $borde ?>" <?= $borde === '' ? 'style="border-left-color: #6f42c1 !important;"' : '' ?>>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge <?= $badge ?>"><i class="bi <?= $icono ?>"></i> <?= $etiqueta ?></span>
                                <small class="text-muted"><i class="bi bi-calendar-event"></i> <?= $fecha_txt ?></small>
                            </div>
                            <p class="card-text text-secondary mb-0"><?= $mensaje ?></p>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-light border text-center mb-0">
                    <i class="bi bi-info-circle"></i> No tienes préstamos activos por el momento.
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== Avisos generales ===== -->
    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-megaphone"></i> Avisos generales</h5>
    <div class="row">
        <?php while($noti = $notificaciones->fetch_assoc()): ?>
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100 border-start border-4 
                    <?php 
                        if($noti['tipo'] == 'Evento') echo 'border-info';
                        elseif($noti['tipo'] == 'Descuento') echo 'border-success';
                        else echo 'border-purple'; 
                    ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge 
                                <?php 
                                    if($noti['tipo'] == 'Evento') echo 'bg-info text-dark';
                                    elseif($noti['tipo'] == 'Descuento') echo 'bg-success';
                                    else echo 'bg-purple text-white'; 
                                ?>">
                                <?= e($noti['tipo']) ?>
                            </span>
                            <small class="text-muted"><i class="bi bi-clock"></i> <?= date('d/m/Y', strtotime($noti['fecha'])) ?></small>
                        </div>
                        <h5 class="card-title fw-bold text-dark"><?= e($noti['titulo']) ?></h5>
                        <p class="card-text text-secondary"><?= e($noti['mensaje']) ?></p>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>