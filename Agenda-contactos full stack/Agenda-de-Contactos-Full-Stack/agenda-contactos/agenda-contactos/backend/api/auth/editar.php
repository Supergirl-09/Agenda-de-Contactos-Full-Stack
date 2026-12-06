<?php
/**
 * POST /api/auth/editar.php   (multipart/form-data + token)
 * Entrada: nombre_de_usuario, password (opcional), foto (opcional)
 * Actualiza los datos del usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
verificarTamanoPeticion();

$pdo = conectarBD();
$usuario = requerirAutenticacion($pdo);

$datos = leerFormulario();
$nombreUsuario = trim((string)($datos['nombre_de_usuario'] ?? ''));
$password = (string)($datos['password'] ?? '');

validarNombreUsuario($nombreUsuario);
if ($password !== '') {
    validarPassword($password);
}

// El nuevo nombre no debe pertenecer a otro usuario
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? AND id <> ? LIMIT 1');
$stmt->execute([$nombreUsuario, $usuario['id']]);
if ($stmt->fetch()) {
    responder(false, 'El nombre de usuario ya está en uso por otra cuenta.', [], 409);
}

$fotoAnterior = $usuario['foto'];
$fotoNueva = hayArchivo('foto') ? guardarImagen($_FILES['foto'], 'usuarios') : null;

$campos = ['nombre_de_usuario = ?'];
$valores = [$nombreUsuario];
if ($password !== '') {
    $campos[] = 'password = ?';
    $valores[] = password_hash($password, PASSWORD_DEFAULT);
}
if ($fotoNueva !== null) {
    $campos[] = 'foto = ?';
    $valores[] = $fotoNueva;
}
$valores[] = $usuario['id'];

try {
    $stmt = $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $campos) . ' WHERE id = ?');
    $stmt->execute($valores);
} catch (PDOException $e) {
    borrarImagen($fotoNueva);
    if ($e->getCode() === '23000') {
        responder(false, 'El nombre de usuario ya está en uso por otra cuenta.', [], 409);
    }
    throw $e;
}

// Si se subió una foto nueva se elimina la anterior del servidor
if ($fotoNueva !== null) {
    borrarImagen($fotoAnterior);
}

$fotoFinal = $fotoNueva !== null ? $fotoNueva : $fotoAnterior;
$datosUsuario = [
    'id'                => $usuario['id'],
    'nombre_de_usuario' => $nombreUsuario,
    'foto'              => urlPublica($fotoFinal),
];

responder(true, 'Perfil actualizado correctamente', [
    'usuario' => $datosUsuario,
    'data'    => $datosUsuario,
]);
