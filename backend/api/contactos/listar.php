<?php
/**
 * GET /api/contactos/listar.php   (token)
 * Lista ÚNICAMENTE los contactos del usuario autenticado (filtro por usuario_id).
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$pdo = conectarBD();
$usuario = requerirAutenticacion($pdo);

$stmt = $pdo->prepare(
    'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
       FROM contactos
      WHERE usuario_id = ?
      ORDER BY nombre ASC, apellido ASC'
);
$stmt->execute([$usuario['id']]);

$contactos = array_map('formatearContacto', $stmt->fetchAll());

responder(true, '', ['data' => $contactos]);  
// 