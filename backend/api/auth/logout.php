<?php
/**
 * POST /api/auth/logout.php   (application/json + token en header)
 * Invalida el token del usuario en la base de datos.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$pdo = conectarBD();
$usuario = requerirAutenticacion($pdo);

$stmt = $pdo->prepare('UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = ?');
$stmt->execute([$usuario['id']]);

responder(true, 'Sesión cerrada correctamente');
