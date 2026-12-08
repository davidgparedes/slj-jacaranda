<?php
session_start();
include '../config/conexion.php';
date_default_timezone_set('America/Mexico_City');

if (!isset($_SESSION['id_usuario']) || empty($_SESSION['carrito'])) { header("Location: ../modulos/carrito.php"); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: ../modulos/carrito.php"); exit(); }

function slj_post(string $k): string {
    $v = $_POST[$k] ?? '';
    return is_string($v) ? $v : '';
}
function slj_repetitivo(string $s): bool {
    $t = mb_strtolower((string)preg_replace('/\s+/u', '', $s), 'UTF-8');
    if ($t === '') { return false; }
    if (preg_match('/(.)\1{3,}/us', $t)) { return true; }
    $chars = preg_split('//u', $t, -1, PREG_SPLIT_NO_EMPTY);
    return count($chars) >= 6 && count(array_unique($chars)) <= 2;
}
function slj_tarjeta_obvia(string $d): bool {
    if (preg_match('/^(\d)\1+$/', $d) || preg_match('/^(\d{1,8})\1+$/', $d)) { return true; }
    $asc = true; $desc = true;
    for ($i = 1; $i < strlen($d); $i++) {
        $dif = (((int)$d[$i] - (int)$d[$i - 1]) + 10) % 10;
        if ($dif !== 1) { $asc = false; }
        if ($dif !== 9) { $desc = false; }
    }
    return $asc || $desc;
}

$id_usuario = (int)$_SESSION['id_usuario'];
$direccion = trim((string)preg_replace('/\s+/u', ' ', slj_post('direccion')));
$codigo_postal = trim(slj_post('codigo_postal'));
$tarjeta = trim(slj_post('tarjeta'));
$expiracion = trim(slj_post('expiracion'));
$cvv = trim(slj_post('cvv'));
$err = [];

// Dirección
$len_dir = mb_strlen($direccion, 'UTF-8');
if ($direccion === '') {
    $err['direccion'] = "Dirección: es obligatoria.";
} elseif ($len_dir < 8 || $len_dir > 40) {
    $err['direccion'] = "Dirección: debe tener entre 8 y 40 caracteres.";
} elseif (!preg_match('/^[\p{L}\d .,#\-\/]+$/u', $direccion)) {
    $err['direccion'] = "Dirección: solo se permiten letras, números y los signos . , # - /";
} else {
    preg_match_all('/\p{L}{2,}/u', $direccion, $m_pal);
    $palabras = $m_pal[0];
    preg_match_all('/\d+/', $direccion, $m_num);
    $numeros = $m_num[0];
    $num_absurdo = false;
    foreach ($numeros as $n) { if (strlen($n) >= 4 && preg_match('/^(\d)\1+$/', $n)) { $num_absurdo = true; } }
    $pal_absurda = false;
    foreach ($palabras as $p) { if (slj_repetitivo($p)) { $pal_absurda = true; } }
    if (count($palabras) < 2) {
        $err['direccion'] = "Dirección: no uses valores como 11111111; escribe calle y colonia (al menos 2 palabras de letras).";
    } elseif (!preg_match('/\d/', $direccion)) {
        $err['direccion'] = "Dirección: incluye al menos un número (número exterior).";
    } elseif ($pal_absurda || $num_absurdo) {
        $err['direccion'] = "Dirección: no uses valores repetidos como aaaa o 1111.";
    }
}

// Código postal
if (!preg_match('/^\d{5}$/', $codigo_postal) || preg_match('/^(\d)\1{4}$/', $codigo_postal)) {
    $err['codigo_postal'] = "Código postal: debe tener exactamente 5 números válidos.";
}

// Tarjeta
if (!preg_match('/^\d{16}$/', $tarjeta)) {
    $err['tarjeta'] = "Tarjeta: el número debe tener exactamente 16 dígitos.";
} elseif (slj_tarjeta_obvia($tarjeta)) {
    $err['tarjeta'] = "Tarjeta: no se aceptan secuencias repetidas u obvias.";
}

// Expiración MM/AA, no vencida
if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiracion, $m_exp)) {
    $err['expiracion'] = "Expiración: usa el formato MM/AA con un mes válido (01 a 12).";
} else {
    $mes_exp = (int)$m_exp[1];
    $anio_exp = 2000 + (int)$m_exp[2];
    $anio_hoy = (int)date('Y');
    $mes_hoy = (int)date('n');
    if ($anio_exp < $anio_hoy || ($anio_exp === $anio_hoy && $mes_exp < $mes_hoy)) {
        $err['expiracion'] = "Expiración: la tarjeta está vencida.";
    }
}

// CVV
if ($cvv === '') {
    $err['cvv'] = "CVV: es obligatorio (3 o 4 dígitos).";
} elseif (!preg_match('/^\d{3,4}$/', $cvv)) {
    $err['cvv'] = "CVV: debe tener 3 o 4 dígitos numéricos.";
}

// Los datos de la tarjeta solo se validan: no se guardan, no se registran y no se devuelven al formulario
$tarjeta = null; $cvv = null;

if (!empty($err)) {
    $_SESSION['checkout_err'] = $err;
    $_SESSION['checkout_old'] = ['direccion' => $direccion, 'codigo_postal' => $codigo_postal, 'expiracion' => $expiracion];
    header("Location: ../modulos/checkout.php");
    exit();
}

// El total se recalcula con los precios de la base de datos; el POST no trae ningún total
$conexion->begin_transaction();
try {
    $sel = $conexion->prepare("SELECT titulo, precio, existencias FROM libros WHERE id_libro = ? FOR UPDATE");
    $total = 0; $lineas = [];
    foreach ($_SESSION['carrito'] as $id_libro => $item) {
        $id_libro = (int)$id_libro; $cantidad = (int)($item['cantidad'] ?? 0);
        if ($cantidad <= 0) { continue; }
        $sel->bind_param("i", $id_libro); $sel->execute(); $sel->store_result(); $sel->bind_result($titulo_bd, $precio_bd, $existencias_bd);
        if (!$sel->fetch()) { throw new RuntimeException('stock'); }
        $sel->free_result();
        if ($cantidad > (int)$existencias_bd) { throw new RuntimeException('stock'); }
        $total += $precio_bd * $cantidad; $lineas[] = [$id_libro, $cantidad, $titulo_bd, $precio_bd];
    }
    if (empty($lineas)) { throw new RuntimeException('stock'); }
    $total = round($total, 2);
    $ins = $conexion->prepare("INSERT INTO compras (id_usuario, total, estado) VALUES (?, ?, 'Completado')");
    $ins->bind_param("id", $id_usuario, $total); $ins->execute(); $id_compra = $conexion->insert_id;
    $env = $conexion->prepare("INSERT INTO envios (id_compra, direccion, codigo_postal) VALUES (?, ?, ?)");
    $env->bind_param("iss", $id_compra, $direccion, $codigo_postal); $env->execute();
    // Detalle de lo comprado (para el ticket). Si falla, la compra no se cancela: el ticket usa el inventario como respaldo.
    try {
        $det = $conexion->prepare("INSERT INTO detalle_compra (id_compra, id_libro, titulo, precio_unitario, cantidad, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        if ($det) {
            foreach ($lineas as $l) {
                $d_libro = (int)$l[0]; $d_cant = (int)$l[1]; $d_tit = (string)$l[2]; $d_precio = (float)$l[3]; $d_sub = round($d_precio * $d_cant, 2);
                $det->bind_param("iisdid", $id_compra, $d_libro, $d_tit, $d_precio, $d_cant, $d_sub); $det->execute();
            }
        }
    } catch (Throwable $e) { error_log("No se pudo guardar el detalle de la compra: " . $e->getMessage()); }
    $upd = $conexion->prepare("UPDATE libros SET existencias = existencias - ? WHERE id_libro = ?");
    $mov = $conexion->prepare("INSERT INTO movimientos_inventario (id_libro, tipo, cantidad, motivo) VALUES (?, 'Salida', ?, ?)");
    $motivo = "Venta en línea - Folio #" . $id_compra;
    foreach ($lineas as $linea) {
        list($id_libro, $cantidad) = $linea;
        $upd->bind_param("ii", $cantidad, $id_libro); $upd->execute();
        $mov->bind_param("iis", $id_libro, $cantidad, $motivo); $mov->execute();
    }
    $conexion->commit();
} catch (RuntimeException $e) {
    $conexion->rollback(); header("Location: ../modulos/carrito.php?error=stock"); exit();
} catch (Throwable $e) {
    $conexion->rollback(); error_log("Error al procesar el pago: " . $e->getMessage()); header("Location: ../modulos/carrito.php?error=pago"); exit();
}
unset($_SESSION['carrito'], $_SESSION['checkout_err'], $_SESSION['checkout_old']);
header("Location: ../modulos/ticket.php?id=" . (int)$id_compra . "&nuevo=1");
exit();
