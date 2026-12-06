<?php
/**
 * GET /api/auth/perfil.php   (Header Authorization: Bearer TOKEN)
 * Devuelve los datos del usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$pdo = conectarBD();
$usuario = requerirAutenticacion($pdo);

responder(true, 'Perfil obtenido correctamente', [
    'data' => [
        'id'                => $usuario['id'],
        'nombre_de_usuario' => $usuario['nombre_de_usuario'],
        'foto'              => urlPublica($usuario['foto']),
        'fecha_registro'    => $usuario['fecha_registro'],
    ],
]);
