<?php
session_start();
include '../config/conexion.php';

// Solo un administrador puede eliminar libros
if (($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: ../modulos/login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    // Al eliminar, la base de datos borrará automáticamente sus comentarios gracias al "ON DELETE CASCADE"
    $stmt = $conexion->prepare("DELETE FROM libros WHERE id_libro = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
header("Location: ../modulos/admin_libros.php");
exit();
?>