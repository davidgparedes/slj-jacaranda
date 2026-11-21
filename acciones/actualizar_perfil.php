<?php
session_start();
include '../config/conexion.php';

// Verificar que venga de un formulario POST y haya sesión activa
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['id_usuario'])) {
    $id_usuario = (int)$_SESSION['id_usuario'];
    $nombre = trim($_POST['nombre'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validaciones del lado del servidor
    if ($nombre === '' || mb_strlen($password) < 8) {
        header("Location: ../modulos/perfil.php?error=password");
        exit();
    }

    // Actualizar nombre y contraseña (consulta preparada)
    $stmt = $conexion->prepare("UPDATE usuarios SET nombre = ?, password = ? WHERE id_usuario = ?");
    $stmt->bind_param("ssi", $nombre, $password, $id_usuario);

    if ($stmt->execute()) {
        // Actualizamos la variable de sesión para que el cambio de nombre se refleje arriba a la derecha al instante
        $_SESSION['nombre'] = $nombre;

        // Redirigimos de vuelta al perfil con un mensaje de éxito
        header("Location: ../modulos/perfil.php?msg=actualizado");
        exit();
    } else {
        error_log("Error actualizando el perfil: " . $stmt->error);
        echo "No se pudo actualizar el perfil. Intenta de nuevo.";
    }
} else {
    header("Location: ../modulos/perfil.php");
    exit();
}
?>