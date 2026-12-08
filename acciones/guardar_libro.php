<?php
session_start();
include '../config/conexion.php';

if (($_SESSION['rol'] ?? '') !== 'admin') { header("Location: ../modulos/login.php"); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: ../modulos/panel_admin.php"); exit(); }

// Lista cerrada de géneros (idéntica a la de modulos/panel_admin.php)
const SLJ_GENEROS = [
    'Ficción', 'Ciencia Ficción', 'Fantasía', 'Misterio / Suspenso', 'Romance',
    'Terror / Horror', 'Novela Histórica', 'Clásicos', 'Poesía', 'Drama',
    'Ensayo', 'Biografía', 'Aventura', 'Infantil / Juvenil', 'Otro'
];

function slj_post(string $k): string {
    $v = $_POST[$k] ?? '';
    return is_string($v) ? $v : '';
}
function slj_limpiar(string $s): string {
    return trim((string)preg_replace('/\s+/u', ' ', $s));
}
// Cadenas repetitivas: aaaa, 1111, abababab...
function slj_repetitivo(string $s): bool {
    $t = mb_strtolower((string)preg_replace('/\s+/u', '', $s), 'UTF-8');
    if ($t === '') { return false; }
    if (preg_match('/(.)\1{3,}/us', $t)) { return true; }
    $chars = preg_split('//u', $t, -1, PREG_SPLIT_NO_EMPTY);
    return count($chars) >= 6 && count(array_unique($chars)) <= 2;
}
// Devuelve el ISBN sin guiones (ISBN-10 o ISBN-13 con dígito verificador) o null si no es válido
function slj_isbn_normalizar(string $v): ?string {
    $v = trim($v);
    if (!preg_match('/^[0-9Xx]+(-[0-9Xx]+){0,4}$/', $v)) { return null; }
    $d = strtoupper(str_replace('-', '', $v));
    if (preg_match('/^(\d)\1+$/', $d)) { return null; }
    if (preg_match('/^\d{9}[\dX]$/', $d)) {
        $s = 0;
        for ($i = 0; $i < 10; $i++) { $s += (10 - $i) * ($d[$i] === 'X' ? 10 : (int)$d[$i]); }
        return ($s % 11 === 0) ? $d : null;
    }
    if (preg_match('/^\d{13}$/', $d)) {
        if (!preg_match('/^97[89]/', $d)) { return null; }
        $s = 0;
        for ($i = 0; $i < 12; $i++) { $s += (int)$d[$i] * ($i % 2 ? 3 : 1); }
        return ((10 - ($s % 10)) % 10 === (int)$d[12]) ? $d : null;
    }
    return null;
}

$isbn_in = slj_post('isbn');
$titulo = slj_limpiar(slj_post('titulo'));
$autor = slj_limpiar(slj_post('autor'));
$editorial = slj_limpiar(slj_post('editorial'));
$genero = trim(slj_post('genero'));
$imagen_portada = trim(slj_post('imagen_portada'));
$precio_txt = trim(slj_post('precio'));
$existencias_txt = trim(slj_post('existencias'));
$errores = [];

// ISBN
$isbn = slj_isbn_normalizar($isbn_in);
if ($isbn === null) { $errores['isbn'] = "ISBN: escribe un ISBN-10 o ISBN-13 válido, con o sin guiones (ej. 978-8432212925)."; }

// Título
if ($titulo === '') {
    $errores['titulo'] = "Título: es obligatorio.";
} elseif (mb_strlen($titulo, 'UTF-8') > 100) {
    $errores['titulo'] = "Título: máximo 100 caracteres.";
} elseif (!preg_match('/^[\p{L}\d .,;:!?¿¡\-\'"()&\/]+$/u', $titulo)) {
    $errores['titulo'] = "Título: usa letras (con acentos y ñ), números ocasionales y la puntuación habitual de títulos.";
} elseif (!preg_match('/\p{L}/u', $titulo)) {
    if (!(preg_match('/^\d{2,4}$/', $titulo) && !preg_match('/^(\d)\1+$/', $titulo))) {
        $errores['titulo'] = "Título: no puede ser solo números ni números repetidos como 111111.";
    }
} elseif (slj_repetitivo($titulo)) {
    $errores['titulo'] = "Título: no uses caracteres repetidos como aaaa o 1111.";
}

// Autor
if ($autor === '') {
    $errores['autor'] = "Autor: es obligatorio.";
} elseif (mb_strlen($autor, 'UTF-8') > 100) {
    $errores['autor'] = "Autor: máximo 100 caracteres.";
} elseif (!preg_match('/^\p{L}+( \p{L}+)+$/u', $autor)) {
    $errores['autor'] = "Autor: escribe nombre y apellido usando solo letras (con acentos, diéresis y ñ) y espacios, sin números ni símbolos.";
} elseif (slj_repetitivo($autor)) {
    $errores['autor'] = "Autor: no uses letras repetidas como aaaa.";
}

// Portada (opcional, pero si se escribe debe ser http:// o https://)
if ($imagen_portada !== '') {
    $host = parse_url($imagen_portada, PHP_URL_HOST);
    $ok = preg_match('/^https?:\/\/\S+$/i', $imagen_portada)
        && mb_strlen($imagen_portada, 'UTF-8') <= 255
        && filter_var($imagen_portada, FILTER_VALIDATE_URL) !== false
        && is_string($host) && ($host === 'localhost' || strpos($host, '.') > 0);
    if (!$ok) { $errores['imagen_portada'] = "Portada: escribe una URL válida que empiece con http:// o https://"; }
}

// Editorial (opcional)
if ($editorial !== '') {
    $len = mb_strlen($editorial, 'UTF-8');
    if ($len < 2 || $len > 100) {
        $errores['editorial'] = "Editorial: debe tener entre 2 y 100 caracteres.";
    } elseif (!preg_match('/^[\p{L}\d .,&\'\-]+$/u', $editorial)) {
        $errores['editorial'] = "Editorial: usa letras y números (también . , & ' -).";
    } elseif (!preg_match('/\p{L}/u', $editorial) || slj_repetitivo($editorial)) {
        $errores['editorial'] = "Editorial: combina letras y números, nunca solo dígitos ni repetidos como 1111.";
    }
}

// Género (lista cerrada)
if (!in_array($genero, SLJ_GENEROS, true)) { $errores['genero'] = "Género: selecciona un género de la lista."; }

// Precio
if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $precio_txt) || (float)$precio_txt <= 0) {
    $errores['precio'] = "Precio: datos incorrectos, solo se ponen cantidades positivas mayores a 0 (máximo 2 decimales, sin negativos como -0.01).";
}

// Existencias
if (!preg_match('/^\d+$/', $existencias_txt) || (int)$existencias_txt > 100000) {
    $errores['existencias'] = "Existencias: datos incorrectos, solo se aceptan números enteros de 0 en adelante (sin negativos como -1 ni decimales; máximo 100000).";
}

$datos_old = [
    'isbn' => $isbn_in, 'titulo' => $titulo, 'autor' => $autor, 'editorial' => $editorial,
    'genero' => $genero, 'imagen_portada' => $imagen_portada, 'precio' => $precio_txt, 'existencias' => $existencias_txt
];

// ISBN duplicado (consulta preparada)
if (empty($errores)) {
    $chk = $conexion->prepare("SELECT 1 FROM libros WHERE isbn = ? LIMIT 1");
    $chk->bind_param("s", $isbn);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) { $errores['isbn'] = "ISBN: ya existe un libro registrado con ese ISBN."; }
    $chk->close();
}

if (!empty($errores)) {
    $_SESSION['libro_errores'] = $errores;
    $_SESSION['libro_old'] = $datos_old;
    header("Location: ../modulos/panel_admin.php?error=1");
    exit();
}

$precio = (float)$precio_txt;
$existencias = (int)$existencias_txt;

try {
    $stmt = $conexion->prepare("INSERT INTO libros (isbn, titulo, autor, editorial, genero, imagen_portada, precio, existencias) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssdi", $isbn, $titulo, $autor, $editorial, $genero, $imagen_portada, $precio, $existencias);
    $stmt->execute();
    unset($_SESSION['libro_errores'], $_SESSION['libro_old']);
    header("Location: ../modulos/panel_admin.php?msg=ok");
    exit();
} catch (Throwable $e) {
    error_log("Error al guardar el libro: " . $e->getMessage());
    if ($e instanceof mysqli_sql_exception && $e->getCode() == 1062) {
        $_SESSION['libro_errores'] = ['isbn' => "ISBN: ya existe un libro registrado con ese ISBN."];
    } else {
        $_SESSION['libro_errores'] = ['general' => "No se pudo guardar el libro. Revisa los datos e intenta de nuevo."];
    }
    $_SESSION['libro_old'] = $datos_old;
    header("Location: ../modulos/panel_admin.php?error=1");
    exit();
}