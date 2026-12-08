<?php
session_start();
include '../config/conexion.php';

// Solo un administrador puede registrar libros
if (($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: ../modulos/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Recibir los datos del formulario
    $isbn = trim($_POST['isbn'] ?? '');
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $editorial = trim($_POST['editorial'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $imagen_portada = trim($_POST['imagen_portada'] ?? '');
    $precio_txt = trim($_POST['precio'] ?? '');
    $existencias_txt = trim($_POST['existencias'] ?? '');

    // ---------- VALIDACIONES DEL LADO DEL SERVIDOR ----------
    $errores = [];
    $patron_letras = '/^\p{L}+( \p{L}+)*$/u';         // solo letras (con acentos) y espacios entre palabras
    $patron_titulo = '/^[\p{L}\d]+( [\p{L}\d]+)*$/u'; // letras y números, con espacios entre palabras

    if (!preg_match('/^[A-Za-z0-9]{1,20}$/', $isbn)) {
        $errores[] = "ISBN: solo se permiten letras y números, sin espacios, guiones ni símbolos (máximo 20 caracteres).";
    }
    if (!preg_match($patron_titulo, $titulo) || mb_strlen($titulo) > 100) {
        $errores[] = "Título: solo se permiten letras, números y espacios (máximo 100 caracteres).";
    }
    if (!preg_match($patron_letras, $autor) || mb_strlen($autor) > 100) {
        $errores[] = "Autor: solo se permiten letras y espacios (máximo 100 caracteres).";
    }
    if ($editorial !== '' && (!preg_match($patron_letras, $editorial) || mb_strlen($editorial) > 100)) {
        $errores[] = "Editorial: solo se permiten letras y espacios (máximo 100 caracteres).";
    }
    if ($genero !== '' && (!preg_match($patron_letras, $genero) || mb_strlen($genero) > 100)) {
        $errores[] = "Género: solo se permiten letras y espacios (máximo 100 caracteres).";
    }
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $precio_txt) || (float)$precio_txt <= 0) {
        $errores[] = "Precio: debe ser un número positivo mayor a 0 (máximo 2 decimales).";
    }
    if (!ctype_digit($existencias_txt) || (int)$existencias_txt > 100000) {
        $errores[] = "Existencias: debe ser un número entero positivo (0 o más), sin signos ni decimales.";
    }

    // La portada es opcional, pero si viene debe ser una URL http(s) válida
    if ($imagen_portada !== '' && !preg_match('/^https?:\/\//i', $imagen_portada)) {
        $imagen_portada = '';
    }

    // Datos escritos, para no obligar al admin a capturarlos de nuevo si hay errores
    $datos_old = [
        'isbn' => $isbn, 'titulo' => $titulo, 'autor' => $autor,
        'editorial' => $editorial, 'genero' => $genero,
        'imagen_portada' => $imagen_portada,
        'precio' => $precio_txt, 'existencias' => $existencias_txt
    ];

    // Si hay errores, regresamos al panel con los mensajes
    if (!empty($errores)) {
        $_SESSION['libro_errores'] = $errores;
        $_SESSION['libro_old'] = $datos_old;
        header("Location: ../modulos/panel_admin.php?error=1");
        exit();
    }

    $precio = (float)$precio_txt;
    $existencias = (int)$existencias_txt;

    // Consulta preparada para insertar el libro (también guarda la portada)
    try {
        $stmt = $conexion->prepare("INSERT INTO libros (isbn, titulo, autor, editorial, genero, imagen_portada, precio, existencias) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssdi", $isbn, $titulo, $autor, $editorial, $genero, $imagen_portada, $precio, $existencias);
        $stmt->execute();

        unset($_SESSION['libro_errores'], $_SESSION['libro_old']);
        // Redirigir de vuelta al panel con mensaje de éxito
        header("Location: ../modulos/panel_admin.php?msg=ok");
        exit();
    } catch (Throwable $e) {
        error_log("Error al guardar el libro: " . $e->getMessage());

        // 1062 = ISBN duplicado (si la columna es única)
        $mensaje = ($e instanceof mysqli_sql_exception && $e->getCode() == 1062)
            ? "ISBN: ya existe un libro registrado con ese ISBN."
            : "No se pudo guardar el libro. Revisa los datos e intenta de nuevo.";

        $_SESSION['libro_errores'] = [$mensaje];
        $_SESSION['libro_old'] = $datos_old;
        header("Location: ../modulos/panel_admin.php?error=1");
        exit();
    }
} else {
    // Si intentan entrar directamente al archivo, regresarlos
    header("Location: ../modulos/panel_admin.php");
    exit();
}
?>