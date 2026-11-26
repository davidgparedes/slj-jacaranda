<?php
session_start();
include '../config/conexion.php';

// Redirigir al login si no hay sesión activa
if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../modulos/login.php");
    exit();
}

$id_usuario = (int)$_SESSION['id_usuario'];
$id_libro = intval($_GET['id'] ?? 0);
$origen = isset($_GET['origen']) ? $_GET['origen'] : 'catalogo';

if ($id_libro <= 0) {
    header("Location: ../modulos/catalogo.php");
    exit();
}

// Verificar si el libro ya está en los favoritos del usuario (consultas preparadas)
$check = $conexion->prepare("SELECT id_favorito FROM favoritos WHERE id_usuario = ? AND id_libro = ?");
$check->bind_param("ii", $id_usuario, $id_libro);
$check->execute();
$check->store_result();
$ya_es_favorito = $check->num_rows > 0;
$check->close();

if ($ya_es_favorito) {
    // Si ya es favorito, lo eliminamos
    $op = $conexion->prepare("DELETE FROM favoritos WHERE id_usuario = ? AND id_libro = ?");
} else {
    // Si no es favorito, lo agregamos
    $op = $conexion->prepare("INSERT INTO favoritos (id_usuario, id_libro) VALUES (?, ?)");
}
$op->bind_param("ii", $id_usuario, $id_libro);
$op->execute();

// Redirigir a la página desde donde se hizo el clic
if ($origen == 'detalle') {
    header("Location: ../modulos/detalle_libro.php?id=$id_libro");
} elseif ($origen == 'favoritos') {
    header("Location: ../modulos/favoritos.php");
} else {
    header("Location: ../modulos/catalogo.php");
}
exit();
?>