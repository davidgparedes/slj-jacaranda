<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$ESTADOS_COMPROBANTE = [
    'comprobante disponible',
    'no disponible',
    'en proceso'
];

function validarEstadoComprobante(string $estado, array $permitidos): string {
    $estadoLimpio = strtolower(trim($estado));
    return in_array($estadoLimpio, $permitidos, true) ? $estadoLimpio : 'en proceso';
}

$tipoOperacion = $_POST['tipo_operacion'] ?? '';
$estadoComprobante = validarEstadoComprobante($_POST['estado_comprobante'] ?? 'en proceso', $ESTADOS_COMPROBANTE);

if ($tipoOperacion === 'compra') {
    $folioCompra = trim($_POST['folio_compra'] ?? '');
    $folioComprobante = ($estadoComprobante === 'comprobante disponible')
        ? ('COMP-SLJ-' . date('Ymd') . '-' . rand(1000, 9999))
        : null;

    echo json_encode([
        'ok' => true,
        'modulo' => 'compras',
        'folio_compra' => $folioCompra,
        'estado_comprobante' => $estadoComprobante,
        'comprobante' => $folioComprobante
    ]);
    exit;
}

if ($tipoOperacion === 'garantia') {
    $folioGarantia = trim($_POST['folio_garantia'] ?? '');
    $comprobanteGarantia = ($estadoComprobante === 'comprobante disponible')
        ? ('GAR-SLJ-' . date('Ymd') . '-' . rand(1000, 9999))
        : null;

    echo json_encode([
        'ok' => true,
        'modulo' => 'garantias',
        'folio_garantia' => $folioGarantia,
        'estado_comprobante' => $estadoComprobante,
        'comprobante_garantia' => $comprobanteGarantia
    ]);
    exit;
}

if ($tipoOperacion === 'devolucion') {
    $folioDevolucion = trim($_POST['folio_devolucion'] ?? '');
    $fechaDevolucionCliente = trim($_POST['fecha_devolucion_cliente'] ?? '');

    if ($fechaDevolucionCliente === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'La fecha de devolución al cliente es obligatoria.']);
        exit;
    }

    $comprobanteDevolucion = ($estadoComprobante === 'comprobante disponible')
        ? ('DEV-SLJ-' . str_replace('-', '', $fechaDevolucionCliente) . '-' . rand(1000, 9999))
        : 'Sin comprobante emitido';

    echo json_encode([
        'ok' => true,
        'modulo' => 'devoluciones',
        'folio_devolucion' => $folioDevolucion,
        'fecha_devolucion_cliente' => $fechaDevolucionCliente,
        'estado_comprobante' => $estadoComprobante,
        'comprobante_devolucion' => $comprobanteDevolucion
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Operación no válida.']);
