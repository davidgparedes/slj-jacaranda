<?php
include '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Recibir los datos del formulario
    $isbn = trim($_POST['isbn'] ?? '');
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $editorial = trim($_POST['editorial'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $existencias = (int)($_POST['existencias'] ?? 0);

    // Consulta preparada para insertar el libro (precio y existencias ya no van concatenados)
    $stmt = $conexion->prepare("INSERT INTO libros (isbn, titulo, autor, editorial, genero, precio, existencias) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssdi", $isbn, $titulo, $autor, $editorial, $genero, $precio, $existencias);

    if ($stmt->execute()) {
        // Redirigir de vuelta al panel con mensaje de éxito
        header("Location: ../modulos/panel_admin.php?msg=ok");
        exit();
    } else {
        error_log("Error al guardar el libro: " . $stmt->error);
        echo "Error al guardar el libro. Revisa los datos e intenta de nuevo.";
    }
} else {
    // Si intentan entrar directamente al archivo, regresarlos
    header("Location: ../modulos/panel_admin.php");
    exit();
}
?>