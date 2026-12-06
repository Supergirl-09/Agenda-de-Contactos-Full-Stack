<?php
/**
 * POST /api/auth/login.php   (application/json)
 * Entrada: { "nombre_de_usuario": "...", "password": "..." }
 * Verifica credenciales con password_verify y genera un token con expiración.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';

exigirMetodo('POST');

$datos = leerJson();
$nombreUsuario = trim((string)($datos['nombre_de_usuario'] ?? ''));
$password = (string)($datos['password'] ?? '');

if ($nombreUsuario === '' || $password === '') {
    responder(false, 'El nombre de usuario y la contraseña son obligatorios.', [], 400);
}

$pdo = conectarBD();

$stmt = $pdo->prepare('SELECT id, nombre_de_usuario, password, foto FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
$stmt->execute([$nombreUsuario]);
$usuario = $stmt->fetch();

if (!$usuario || !password_verify($password, $usuario['password'])) {
    responder(false, 'Usuario o clave incorrectos.', [], 401);
}

// Token aleatorio de 64 caracteres hexadecimales + fecha de expiración
$token = bin2hex(random_bytes(32));
$stmt = $pdo->prepare('UPDATE usuarios SET token = ?, token_expiracion = DATE_ADD(NOW(), INTERVAL ? HOUR) WHERE id = ?');
$stmt->execute([$token, TOKEN_HORAS, $usuario['id']]);

responder(true, 'Inicio de sesión exitoso', [
    'token'   => $token,
    'usuario' => [
        'id'                => (int)$usuario['id'],
        'nombre_de_usuario' => $usuario['nombre_de_usuario'],
        'foto'              => urlPublica($usuario['foto']),
    ],
]);
