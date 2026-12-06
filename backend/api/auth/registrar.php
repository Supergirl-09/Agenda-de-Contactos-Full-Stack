<?php
/**
 * POST /api/auth/registrar.php   (multipart/form-data)
 * Entrada: nombre_de_usuario, password, foto (opcional)
 * Registra un usuario guardando la contraseña con password_hash().
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';

exigirMetodo('POST');
verificarTamanoPeticion();

$datos = leerFormulario();
$nombreUsuario = trim((string)($datos['nombre_de_usuario'] ?? ''));
$password = (string)($datos['password'] ?? '');

validarNombreUsuario($nombreUsuario);
validarPassword($password);

$pdo = conectarBD();

// Verificar que el nombre de usuario no exista
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
$stmt->execute([$nombreUsuario]);
if ($stmt->fetch()) {
    responder(false, 'El nombre de usuario ya está registrado.', [], 409);
}

// Foto opcional
$foto = hayArchivo('foto') ? guardarImagen($_FILES['foto'], 'usuarios') : null;

try {
    $stmt = $pdo->prepare('INSERT INTO usuarios (nombre_de_usuario, password, foto) VALUES (?, ?, ?)');
    $stmt->execute([$nombreUsuario, password_hash($password, PASSWORD_DEFAULT), $foto]);
} catch (PDOException $e) {
    borrarImagen($foto);
    if ($e->getCode() === '23000') { // llave UNIQUE duplicada
        responder(false, 'El nombre de usuario ya está registrado.', [], 409);
    }
    throw $e;
}

$id = (int)$pdo->lastInsertId();

responder(true, 'Usuario registrado correctamente', [
    'usuario' => [
        'id'                => $id,
        'nombre_de_usuario' => $nombreUsuario,
        'foto'              => urlPublica($foto),
    ],
]);
