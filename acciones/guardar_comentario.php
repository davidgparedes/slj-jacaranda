<?php
session_start();
include '../config/conexion.php';

// Verificamos que el usuario esté logueado y que los datos vengan por POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['id_usuario'])) {

    $id_libro = (int)($_POST['id_libro'] ?? 0);
    $id_usuario = (int)$_SESSION['id_usuario'];
    // La calificación siempre queda entre 1 y 5, aunque alteren el formulario
    $calificacion = max(1, min(5, (int)($_POST['calificacion'] ?? 5)));
    $comentario = trim($_POST['comentario'] ?? '');

    if ($id_libro <= 0 || $comentario === '') {
        header("Location: ../modulos/catalogo.php");
        exit();
    }

    // Consulta preparada: el comentario NUNCA se concatena al SQL
    $stmt = $conexion->prepare("INSERT INTO comentarios (id_libro, id_usuario, calificacion, comentario, fecha) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiis", $id_libro, $id_usuario, $calificacion, $comentario);

    if ($stmt->execute()) {
        // Si todo sale bien, regresamos a la página del libro con un mensaje de éxito
        header("Location: ../modulos/detalle_libro.php?id=$id_libro&msg=comentario_ok");
        exit();
    } else {
        error_log("Error al guardar el comentario: " . $stmt->error);
        echo "Error al guardar el comentario. Intenta de nuevo.";
    }
} else {
    // Si intenta entrar sin sesión, lo mandamos al login
    header("Location: ../modulos/login.php");
    exit();
}
?>