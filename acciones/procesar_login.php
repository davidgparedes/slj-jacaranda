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
$existe = $stmt->fetch();
$stmt->close();

$acceso_ok = false;
if ($existe) {
    $info = password_get_info((string)$password_bd);
    if (!empty($info['algo'])) {
        // Contraseña ya guardada con hash
        $acceso_ok = password_verify($password, (string)$password_bd);
    } else {
        // Cuenta antigua con contraseña en texto plano: se valida y se migra a hash al entrar
        $acceso_ok = hash_equals((string)$password_bd, $password);
        if ($acceso_ok) {
            $nuevo_hash = password_hash($password, PASSWORD_DEFAULT);
            $mig = $conexion->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ?");
            $mig->bind_param("si", $nuevo_hash, $id_usuario);
            $mig->execute();
            $mig->close();
        }
    }
}

if ($acceso_ok) {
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