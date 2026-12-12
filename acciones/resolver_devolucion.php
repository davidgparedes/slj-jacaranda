<?php
// acciones/resolver_devolucion.php
// Aprueba o rechaza una devolución desde el panel del administrador.
// Acepta id_devolucion (o id) y accion (o estado / decision): aprobar|aprobada|rechazar|rechazada.
session_start();
include '../config/conexion.php';

if (($_SESSION['rol'] ?? '') !== 'admin') { header("Location: ../modulos/login.php"); exit(); }

function slj_volver(string $fallback, string $query): void {
    $destino = $fallback;
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref !== '') {
        $p = parse_url($ref);
        if (($p['host'] ?? '') === ($_SERVER['HTTP_HOST'] ?? '') && isset($p['path'])) {
            $destino = $p['path'];
        }
    }
    header("Location: " . $destino . '?' . $query);
    exit();
}

$entrada = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$id = (int)($entrada['id_devolucion'] ?? $entrada['id'] ?? 0);
$accion = strtolower(trim((string)($entrada['accion'] ?? $entrada['estado'] ?? $entrada['decision'] ?? '')));

if (in_array($accion, ['aprobar', 'aprobada', 'aprobado'], true)) { $estado = 'Aprobada'; }
elseif (in_array($accion, ['rechazar', 'rechazada', 'rechazado'], true)) { $estado = 'Rechazada'; }
else { $estado = ''; }

$fallback = '../modulos/panel_admin.php';
if ($id <= 0 || $estado === '') { slj_volver($fallback, 'error=devolucion_datos'); }

$estado_comp = ($estado === 'Aprobada') ? 'comprobante disponible' : 'no disponible';
$comprobante = ($estado === 'Aprobada') ? ('DEV-SLJ-' . date('Ymd') . '-' . random_int(1000, 9999)) : 'Sin comprobante emitido';

try {
    // Con las columnas de comprobante (ALTER TABLE devoluciones ya aplicado)
    $stmt = $conexion->prepare("UPDATE devoluciones SET estado = ?, estado_comprobante = ?, comprobante_devolucion = ? WHERE id_devolucion = ?");
    $stmt->bind_param("sssi", $estado, $estado_comp, $comprobante, $id);
    $stmt->execute();
} catch (Throwable $e) {
    try {
        $stmt = $conexion->prepare("UPDATE devoluciones SET estado = ? WHERE id_devolucion = ?");
        $stmt->bind_param("si", $estado, $id);
        $stmt->execute();
    } catch (Throwable $e2) {
        error_log("Error al resolver devolución: " . $e2->getMessage());
        slj_volver($fallback, 'error=devolucion_bd');
    }
}
slj_volver($fallback, 'msg=devolucion_' . strtolower($estado));
