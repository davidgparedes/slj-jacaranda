<?php
session_start();
include '../config/conexion.php';

// Misma zona horaria que las pantallas de Préstamos y Avisos, para que las fechas coincidan
date_default_timezone_set('America/Mexico_City');

// Solo usuarios con sesión pueden operar préstamos
if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../modulos/login.php");
    exit();
}

$id_sesion = (int)$_SESSION['id_usuario'];
$es_admin = (($_SESSION['rol'] ?? '') === 'admin');
$accion = $_GET['accion'] ?? '';

// 1. REGISTRAR UN NUEVO PRÉSTAMO
if ($accion === 'prestar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Un cliente solo puede pedir préstamos a su nombre; el admin elige al usuario
    $id_usuario = $es_admin ? (int)($_POST['id_usuario'] ?? 0) : $id_sesion;
    $id_libro = (int)($_POST['id_libro'] ?? 0);
    $fecha_prestamo = date('Y-m-d');
    $fecha_limite = $_POST['fecha_limite'] ?? '';

    // Validar que la fecha tenga formato válido y no sea anterior a hoy
    $d = DateTime::createFromFormat('Y-m-d', $fecha_limite);
    $fecha_valida = $d && $d->format('Y-m-d') === $fecha_limite && $fecha_limite >= $fecha_prestamo;

    if (!$fecha_valida || $id_usuario <= 0 || $id_libro <= 0) {
        header("Location: ../modulos/prestamos.php?msg=datosinvalidos");
        exit();
    }

    $conexion->begin_transaction();
    try {
        // Descontar 1 unidad solo si hay existencias
        $upd = $conexion->prepare("UPDATE libros SET existencias = existencias - 1 WHERE id_libro = ? AND existencias > 0");
        $upd->bind_param("i", $id_libro);
        if (!$upd->execute()) {
            throw new Exception($upd->error);
        }
        if ($upd->affected_rows === 0) {
            $conexion->rollback();
            header("Location: ../modulos/prestamos.php?msg=sinstock");
            exit();
        }

        // Insertar el préstamo (consulta preparada)
        $ins = $conexion->prepare("INSERT INTO prestamos (id_usuario, id_libro, fecha_prestamo, fecha_limite, estatus) VALUES (?, ?, ?, ?, 'activo')");
        $ins->bind_param("iiss", $id_usuario, $id_libro, $fecha_prestamo, $fecha_limite);
        if (!$ins->execute()) {
            throw new Exception($ins->error);
        }

        $conexion->commit();
        header("Location: ../modulos/prestamos.php?msg=prestadook");
        exit();
    } catch (Throwable $e) {
        $conexion->rollback();
        error_log("Error al registrar préstamo: " . $e->getMessage());
        header("Location: ../modulos/prestamos.php?msg=errorprestamo");
        exit();
    }
}

// 2. REGISTRAR LA DEVOLUCIÓN DE UN LIBRO
if ($accion === 'devolver' && isset($_GET['id'])) {
    $id_prestamo = (int)$_GET['id'];

    // El libro y el dueño se toman de la base de datos, no de la URL
    $sel = $conexion->prepare("SELECT id_libro, id_usuario, estatus FROM prestamos WHERE id_prestamo = ?");
    $sel->bind_param("i", $id_prestamo);
    $sel->execute();
    $sel->bind_result($id_libro, $id_dueno, $estatus);
    $existe = $sel->fetch();
    $sel->close();

    if (!$existe || $estatus === 'devuelto' || (!$es_admin && (int)$id_dueno !== $id_sesion)) {
        header("Location: ../modulos/prestamos.php");
        exit();
    }

    $conexion->begin_transaction();
    try {
        // Marcar el estatus como 'devuelto'
        $upd = $conexion->prepare("UPDATE prestamos SET estatus = 'devuelto' WHERE id_prestamo = ?");
        $upd->bind_param("i", $id_prestamo);
        if (!$upd->execute()) {
            throw new Exception($upd->error);
        }

        // Regresar 1 unidad al inventario del libro
        $inv = $conexion->prepare("UPDATE libros SET existencias = existencias + 1 WHERE id_libro = ?");
        $inv->bind_param("i", $id_libro);
        if (!$inv->execute()) {
            throw new Exception($inv->error);
        }

        $conexion->commit();
        header("Location: ../modulos/prestamos.php?msg=devueltook");
        exit();
    } catch (Throwable $e) {
        $conexion->rollback();
        error_log("Error al registrar devolución: " . $e->getMessage());
        header("Location: ../modulos/prestamos.php?msg=errorprestamo");
        exit();
    }
}

// Si entran sin acción válida
header("Location: ../modulos/prestamos.php");
exit();
?>