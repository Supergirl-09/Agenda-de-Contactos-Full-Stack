<?php
/**
 * Funciones auxiliares compartidas por todos los endpoints:
 * respuestas JSON, lectura de datos, sanitización, validaciones e imágenes.
 */

// Tiempo de vida del token (en horas)
define('TOKEN_HORAS', 24);

// Tamaño máximo permitido para imágenes (5 MB)
define('MAX_IMAGEN_BYTES', 5 * 1024 * 1024);

// false = siempre responde HTTP 200 y el resultado se indica en "success".
//         Es la opción más compatible con el Front-End de cualquier equipo.
// true  = usa códigos HTTP reales (400, 401, 404, 409, 500...).
define('USAR_CODIGOS_HTTP', false);

// Cualquier excepción no controlada (por ejemplo un error de SQL) se registra
// en el log del servidor y el cliente solo recibe un mensaje genérico.
set_exception_handler(function ($e) {
    error_log('[API Agenda] ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    responder(false, 'Ocurrió un error interno en el servidor. Intenta más tarde.', [], 500);
});

/* ============================================================
 * Respuestas
 * ============================================================ */

/**
 * Envía la respuesta JSON estándar del contrato y termina la ejecución.
 */
function responder(bool $success, string $message = '', array $extra = [], int $codigo = 200): void
{
    if (USAR_CODIGOS_HTTP) {
        http_response_code($codigo);
    }
    $respuesta = ['success' => $success];
    if ($message !== '') {
        $respuesta['message'] = $message;
    }
    echo json_encode($respuesta + $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Rechaza la petición si no usa el método HTTP esperado.
 */
function exigirMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        responder(false, 'Método no permitido. Utiliza ' . $metodo . '.', [], 405);
    }
}

/* ============================================================
 * Lectura de datos de entrada
 * ============================================================ */

/**
 * Lee un cuerpo application/json. Si no hay JSON válido usa $_POST como respaldo.
 */
function leerJson(): array
{
    $crudo = file_get_contents('php://input');
    if ($crudo !== false && $crudo !== '') {
        $datos = json_decode($crudo, true);
        if (is_array($datos)) {
            return $datos;
        }
    }
    return $_POST;
}

/**
 * Lee un formulario multipart/form-data. Si llega vacío intenta leer JSON.
 */
function leerFormulario(): array
{
    return !empty($_POST) ? $_POST : leerJson();
}

/**
 * Si la petición supera post_max_size, PHP deja $_POST y $_FILES vacíos.
 * Aquí se detecta para dar un mensaje claro en lugar de "campo obligatorio".
 */
function verificarTamanoPeticion(): void
{
    $longitud = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $tipo = $_SERVER['CONTENT_TYPE'] ?? '';
    if ($longitud > 0 && empty($_POST) && empty($_FILES) && stripos($tipo, 'multipart/form-data') !== false) {
        responder(false, 'La petición excede el tamaño máximo permitido por el servidor. Usa una imagen más ligera.', [], 413);
    }
}

/* ============================================================
 * Sanitización y validación
 * ============================================================ */

/**
 * Obtiene un campo de texto sanitizado: quita espacios, etiquetas HTML
 * y escapa caracteres especiales con htmlspecialchars().
 */
function texto(array $datos, string $campo): string
{
    $valor = $datos[$campo] ?? '';
    if (is_array($valor)) {
        return '';
    }
    return htmlspecialchars(trim(strip_tags((string)$valor)), ENT_QUOTES, 'UTF-8');
}

function longitud(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function nuloSiVacio(string $valor): ?string
{
    return $valor === '' ? null : $valor;
}

function validarNombreUsuario(string $usuario): void
{
    if ($usuario === '') {
        responder(false, 'El nombre de usuario es obligatorio.', [], 400);
    }
    if (longitud($usuario) < 3 || longitud($usuario) > 50) {
        responder(false, 'El nombre de usuario debe tener entre 3 y 50 caracteres.', [], 400);
    }
    if (!preg_match('/^[\p{L}\p{N}_.\-@ ]+$/u', $usuario)) {
        responder(false, 'El nombre de usuario solo puede contener letras, números, espacios y los caracteres _ . - @', [], 400);
    }
}

function validarPassword(string $password): void
{
    if (strlen($password) < 6) {
        responder(false, 'La contraseña debe tener al menos 6 caracteres.', [], 400);
    }
    if (strlen($password) > 72) {
        responder(false, 'La contraseña no puede tener más de 72 caracteres.', [], 400);
    }
}

function validarId($valor): int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || $id === null) {
        responder(false, 'El id del contacto no es válido.', [], 400);
    }
    return (int)$id;
}

/**
 * Valida y sanitiza los campos de un contacto. Devuelve el arreglo limpio.
 */
function validarContacto(array $datos): array
{
    $c = [
        'nombre'    => texto($datos, 'nombre'),
        'apellido'  => texto($datos, 'apellido'),
        'telefono'  => texto($datos, 'telefono'),
        'email'     => texto($datos, 'email'),
        'direccion' => texto($datos, 'direccion'),
        'notas'     => texto($datos, 'notas'),
    ];

    if ($c['nombre'] === '') {
        responder(false, 'El nombre es obligatorio.', [], 400);
    }
    if (longitud($c['nombre']) > 100) {
        responder(false, 'El nombre no puede tener más de 100 caracteres.', [], 400);
    }
    if (longitud($c['apellido']) > 100) {
        responder(false, 'El apellido no puede tener más de 100 caracteres.', [], 400);
    }
    if ($c['telefono'] === '') {
        responder(false, 'El teléfono es obligatorio.', [], 400);
    }
    if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $c['telefono'])) {
        responder(false, 'El teléfono debe tener entre 7 y 20 caracteres (solo números, espacios, +, - y paréntesis).', [], 400);
    }
    if ($c['email'] !== '' && (longitud($c['email']) > 120 || !filter_var($c['email'], FILTER_VALIDATE_EMAIL))) {
        responder(false, 'El correo electrónico no tiene un formato válido.', [], 400);
    }
    if (longitud($c['direccion']) > 255) {
        responder(false, 'La dirección no puede tener más de 255 caracteres.', [], 400);
    }
    if (longitud($c['notas']) > 2000) {
        responder(false, 'Las notas no pueden tener más de 2000 caracteres.', [], 400);
    }
    return $c;
}

/**
 * Da formato a una fila de la tabla contactos según el contrato JSON.
 */
function formatearContacto(array $f): array
{
    return [
        'id'        => (int)$f['id'],
        'nombre'    => (string)$f['nombre'],
        'apellido'  => (string)($f['apellido'] ?? ''),
        'telefono'  => (string)$f['telefono'],
        'email'     => (string)($f['email'] ?? ''),
        'direccion' => (string)($f['direccion'] ?? ''),
        'notas'     => (string)($f['notas'] ?? ''),
        'foto'      => urlPublica($f['foto'] ?? ''),
    ];
}

/* ============================================================
 * URLs públicas e imágenes
 * ============================================================ */

/**
 * URL pública de la carpeta /api, p. ej. https://equipo.alwaysdata.net/api
 */
function urlBaseApi(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || stripos($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '', 'https') !== false
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    $esquema = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // SCRIPT_NAME = /api/auth/login.php  ->  /api
    $rutaApi = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    return $esquema . '://' . $host . $rutaApi;
}

/**
 * Convierte la ruta guardada en BD (uploads/contactos/x.jpg) en URL pública completa.
 */
function urlPublica(?string $ruta): string
{
    if ($ruta === null || $ruta === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $ruta)) {
        return $ruta;
    }
    return urlBaseApi() . '/' . ltrim($ruta, '/');
}

function hayArchivo(string $campo): bool
{
    return isset($_FILES[$campo])
        && is_array($_FILES[$campo])
        && !is_array($_FILES[$campo]['error'] ?? null)
        && ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/**
 * Valida (JPG, PNG o WEBP reales) y guarda la imagen en /api/uploads/{carpeta}/.
 * Devuelve la ruta relativa que se almacena en la base de datos.
 */
function guardarImagen(array $archivo, string $carpeta): string
{
    $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        responder(false, 'La imagen supera el tamaño máximo permitido por el servidor.', [], 400);
    }
    if ($error !== UPLOAD_ERR_OK) {
        responder(false, 'No se pudo recibir la imagen. Intenta de nuevo.', [], 400);
    }
    if (($archivo['size'] ?? 0) > MAX_IMAGEN_BYTES) {
        responder(false, 'La imagen no debe superar 5 MB.', [], 400);
    }
    if (!is_uploaded_file($archivo['tmp_name'])) {
        responder(false, 'Archivo de imagen no válido.', [], 400);
    }

    $extension = strtolower(pathinfo($archivo['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        responder(false, 'Formato de imagen no permitido. Solo se aceptan JPG, PNG o WEBP.', [], 400);
    }

    // Se revisa el contenido real del archivo, no solo la extensión
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($archivo['tmp_name']);
    if ($info === false || !isset($permitidos[$info['mime']])) {
        responder(false, 'El archivo no es una imagen JPG, PNG o WEBP válida.', [], 400);
    }

    $directorio = dirname(__DIR__) . '/uploads/' . $carpeta;
    if (!is_dir($directorio) && !@mkdir($directorio, 0755, true)) {
        responder(false, 'No se pudo preparar la carpeta de imágenes.', [], 500);
    }

    $nombre = bin2hex(random_bytes(16)) . '.' . $permitidos[$info['mime']];
    if (!move_uploaded_file($archivo['tmp_name'], $directorio . '/' . $nombre)) {
        responder(false, 'No se pudo guardar la imagen en el servidor.', [], 500);
    }
    return 'uploads/' . $carpeta . '/' . $nombre;
}

/**
 * Elimina físicamente una imagen guardada en /uploads (si existe).
 */
function borrarImagen(?string $ruta): void
{
    if (!$ruta || strpos($ruta, 'uploads/') !== 0 || strpos($ruta, '..') !== false) {
        return;
    }
    $absoluta = dirname(__DIR__) . '/' . $ruta;
    if (is_file($absoluta)) {
        @unlink($absoluta);
    }
}
