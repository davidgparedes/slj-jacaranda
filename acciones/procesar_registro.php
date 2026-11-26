<?php
session_start();
include '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../modulos/registro.php");
    exit();
}

$nombre   = trim($_POST['nombre'] ?? '');
$correo   = trim($_POST['correo'] ?? '');
$password = $_POST['password'] ?? '';

// Validaciones del lado del servidor (el navegador se puede saltar)
if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../modulos/registro.php?error=datos");
    exit();
}
if (mb_strlen($password) < 8) {
    header("Location: ../modulos/registro.php?error=password");
    exit();
}

// Verificar si el correo ya existe (consulta preparada)
$check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
$check->bind_param("s", $correo);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    $check->close();
    header("Location: ../modulos/registro.php?error=correo");
    exit();
}
$check->close();

// Insertar el nuevo usuario con rol de cliente; la contraseña se guarda con hash
$rol = 'cliente';
$password_hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conexion->prepare("INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $nombre, $correo, $password_hash, $rol);

if ($stmt->execute()) {
    // Auto-iniciar sesión después de registrarse
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $conexion->insert_id;
    $_SESSION['nombre'] = $nombre;
    $_SESSION['rol'] = 'cliente';

    header("Location: ../modulos/catalogo.php?msg=bienvenido");
    exit();
} else {
    error_log("Error al registrar usuario: " . $stmt->error);
    header("Location: ../modulos/registro.php?error=datos");
    exit();
}
?>