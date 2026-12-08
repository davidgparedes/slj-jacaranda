<?php
session_start();
include '../config/conexion.php';

// Solo un administrador puede registrar libros
if (($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: ../modulos/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Recibir los datos del formulario
    $isbn = trim($_POST['isbn'] ?? '');
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $editorial = trim($_POST['editorial'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $imagen_portada = trim($_POST['imagen_portada'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $existencias = (int)($_POST['existencias'] ?? 0);

    // Validaciones del lado del servidor
    if ($isbn === '' || $titulo === '' || $autor === '' || $precio < 0 || $existencias < 0) {
        header("Location: ../modulos/panel_admin.php");
        exit();
    }
    // La portada es opcional, pero si viene debe ser una URL http(s) válida
    if ($imagen_portada !== '' && !preg_match('/^https?:\/\//i', $imagen_portada)) {
        $imagen_portada = '';
    }

    // Consulta preparada para insertar el libro (ahora también guarda la portada)
    $stmt = $conexion->prepare("INSERT INTO libros (isbn, titulo, autor, editorial, genero, imagen_portada, precio, existencias) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssdi", $isbn, $titulo, $autor, $editorial, $genero, $imagen_portada, $precio, $existencias);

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