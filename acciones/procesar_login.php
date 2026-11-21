<?php
session_start();
include '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../modulos/login.php");
    exit();
}

$correo   = trim($_POST['correo'] ?? '');
$password = $_POST['password'] ?? '';

// Consulta preparada: el correo NUNCA se concatena al SQL,
// así que algo como ' OR '1'='1 se trata solo como texto.
$stmt = $conexion->prepare("SELECT id_usuario, nombre, rol, password FROM usuarios WHERE correo = ?");
$stmt->bind_param("s", $correo);
$stmt->execute();
$stmt->bind_result($id_usuario, $nombre, $rol, $password_bd);

if ($stmt->fetch() && hash_equals((string)$password_bd, $password)) {
    // Evita fijación de sesión
    session_regenerate_id(true);

    // Guardamos los datos en la sesión
    $_SESSION['id_usuario'] = $id_usuario;
    $_SESSION['nombre'] = $nombre;
    $_SESSION['rol'] = $rol;

    // Redirigir según el rol
    if ($rol === 'admin') {
        header("Location: ../modulos/panel_admin.php");
    } else {
        header("Location: ../modulos/catalogo.php");
    }
    exit();
}

// Correo inexistente o contraseña incorrecta (mismo mensaje en ambos casos)
header("Location: ../modulos/login.php?error=1");
exit();
?>