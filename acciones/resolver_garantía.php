<?php
// acciones/resolver_garantia.php
// Aprueba o rechaza una garantía desde el panel del administrador.
// Acepta id_garantia (o id) y accion (o estado / decision): aprobar|aprobada|rechazar|rechazada.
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
$id = (int)($entrada['id_garantia'] ?? $entrada['id'] ?? 0);
$accion = strtolower(trim((string)($entrada['accion'] ?? $entrada['estado'] ?? $entrada['decision'] ?? '')));

if (in_array($accion, ['aprobar', 'aprobada', 'aprobado'], true)) { $estado = 'Aprobada'; }
elseif (in_array($accion, ['rechazar', 'rechazada', 'rechazado'], true)) { $estado = 'Rechazada'; }
else { $estado = ''; }

$fallback = '../modulos/panel_admin.php';
if ($id <= 0 || $estado === '') { slj_volver($fallback, 'error=garantia_datos'); }

// Estado del comprobante: aprobada -> disponible (con folio); rechazada -> no disponible
$estado_comp = ($estado === 'Aprobada') ? 'comprobante disponible' : 'no disponible';
$folio = ($estado === 'Aprobada') ? ('GAR-SLJ-' . date('Ymd') . '-' . random_int(1000, 9999)) : null;

try {
    // Con las columnas de comprobante (ALTER TABLE garantias ya aplicado)
    $stmt = $conexion->prepare("UPDATE garantias SET estado = ?, estado_comprobante = ?, folio_comprobante_garantia = ?, fecha_garantia = NOW() WHERE id_garantia = ?");
    $stmt->bind_param("sssi", $estado, $estado_comp, $folio, $id);
    $stmt->execute();
} catch (Throwable $e) {
    // Si esas columnas aún no existen, se actualiza solo el estado
    try {
        $stmt = $conexion->prepare("UPDATE garantias SET estado = ? WHERE id_garantia = ?");
        $stmt->bind_param("si", $estado, $id);
        $stmt->execute();
    } catch (Throwable $e2) {
        error_log("Error al resolver garantía: " . $e2->getMessage());
        slj_volver($fallback, 'error=garantia_bd');
    }
}
slj_volver($fallback, 'msg=garantia_' . strtolower($estado));
