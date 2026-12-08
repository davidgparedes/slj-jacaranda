<?php
session_start();
include '../config/conexion.php';

// Validar que haya sesión y el carrito no esté vacío
if (!isset($_SESSION['id_usuario']) || empty($_SESSION['carrito'])) {
    header("Location: ../modulos/carrito.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_usuario = (int)$_SESSION['id_usuario'];

    // Recibir los datos de envío y validarlos en el servidor
    $direccion = trim($_POST['direccion'] ?? '');
    $codigo_postal = trim($_POST['codigo_postal'] ?? '');

    // Dirección alfanumérica con formato válido: letras, números y . , # -
    // (al menos una letra y un número; de 8 a 40 caracteres)
    if (!preg_match('/^(?=.*\p{L})(?=.*\d)[\p{L}\d .,#\-]{8,40}$/u', $direccion)) {
        header("Location: ../modulos/checkout.php?error=direccion");
        exit();
    }
    // Código postal: exactamente 5 números
    if (!preg_match('/^\d{5}$/', $codigo_postal)) {
        header("Location: ../modulos/checkout.php?error=cp");
        exit();
    }

    // Todo el cobro va en una transacción: o se registra completo o no se registra nada
    $conexion->begin_transaction();
    try {
        // 0. Calcular el total con los precios y existencias REALES de la base de datos
        //    (ya no se confía en el "total" que manda el navegador)
        $sel = $conexion->prepare("SELECT precio, existencias FROM libros WHERE id_libro = ? FOR UPDATE");
        $total = 0;
        $lineas = [];
        foreach ($_SESSION['carrito'] as $id_libro => $item) {
            $id_libro = (int)$id_libro;
            $cantidad = (int)$item['cantidad'];
            if ($cantidad <= 0) {
                continue;
            }
            $sel->bind_param("i", $id_libro);
            $sel->execute();
            $sel->store_result();
            $sel->bind_result($precio_bd, $existencias_bd);
            if (!$sel->fetch()) {
                throw new RuntimeException('stock'); // el libro ya no existe
            }
            $sel->free_result();
            if ($cantidad > (int)$existencias_bd) {
                throw new RuntimeException('stock'); // no alcanzan las existencias
            }
            $total += $precio_bd * $cantidad;
            $lineas[] = [$id_libro, $cantidad];
        }
        if (empty($lineas)) {
            throw new RuntimeException('stock');
        }
        $total = round($total, 2);

        // 1. Registrar la transacción global en 'compras'
        $ins = $conexion->prepare("INSERT INTO compras (id_usuario, total, estado) VALUES (?, ?, 'Completado')");
        $ins->bind_param("id", $id_usuario, $total);
        $ins->execute();
        $id_compra = $conexion->insert_id; // Obtenemos el folio generado

        // 2. Registrar los datos de entrega en 'envios'
        $env = $conexion->prepare("INSERT INTO envios (id_compra, direccion, codigo_postal) VALUES (?, ?, ?)");
        $env->bind_param("iss", $id_compra, $direccion, $codigo_postal);
        $env->execute();

        // 3. Descontar existencias libro por libro
        $upd = $conexion->prepare("UPDATE libros SET existencias = existencias - ? WHERE id_libro = ?");
        $mov = $conexion->prepare("INSERT INTO movimientos_inventario (id_libro, tipo, cantidad, motivo) VALUES (?, 'Salida', ?, ?)");
        $motivo = "Venta en línea - Folio #" . $id_compra;
        foreach ($lineas as $linea) {
            list($id_libro, $cantidad) = $linea;

            // Restar del inventario
            $upd->bind_param("ii", $cantidad, $id_libro);
            $upd->execute();

            // Registrar en el historial de movimientos (Req 15)
            $mov->bind_param("iis", $id_libro, $cantidad, $motivo);
            $mov->execute();
        }

        $conexion->commit();
    } catch (RuntimeException $e) {
        $conexion->rollback();
        header("Location: ../modulos/carrito.php?error=stock");
        exit();
    } catch (Throwable $e) {
        $conexion->rollback();
        error_log("Error al procesar el pago: " . $e->getMessage());
        header("Location: ../modulos/carrito.php?error=pago");
        exit();
    }

    // 4. Vaciar el carrito virtual
    unset($_SESSION['carrito']);

    // 5. Redirigir al historial para ver el éxito
    header("Location: ../modulos/historial_compras.php?msg=compra_exitosa");
    exit();
} else {
    header("Location: ../modulos/carrito.php");
    exit();
}
?>