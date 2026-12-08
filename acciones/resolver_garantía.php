<?php
require_once '../includes/componentes.php';
slj_requiere_admin();
include '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../modulos/panel_admin.php#solicitudes-devolucion');
    exit();
}

$id_garantia = (int)($_POST['id_garantia'] ?? 0);
$decision = $_POST['decision'] ?? '';

// Solo se aceptan estas dos decisiones
if ($id_garantia <= 0 || !in_array($decision, ['Aprobada', 'Rechazada'], true)) {
    header('Location: ../modulos/panel_admin.php?msg_gar=error#solicitudes-devolucion');
    exit();
}

try {
    // Solo se puede resolver una solicitud que siga pendiente
    $stmt = $conexion->prepare("UPDATE garantias SET estado = ? WHERE id_garantia = ? AND estado = 'Pendiente'");
    $stmt->bind_param("si", $decision, $id_garantia);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $msg = ($decision === 'Aprobada') ? 'aprobada' : 'rechazada';
    } else {
        $msg = 'error';
    }
} catch (Throwable $e) {
    error_log("Error al resolver la garantía: " . $e->getMessage());
    $msg = 'error';
}

header('Location: ../modulos/panel_admin.php?msg_gar=' . $msg . '#solicitudes-devolucion');
exit();
?>
