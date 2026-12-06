<?php
/**
 * POST /api/contactos/eliminar.php   (application/json + token)
 * Entrada: { "id": 1 }
 * Elimina el contacto (y su imagen) solo si pertenece al usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$pdo = conectarBD();
$usuario = requerirAutenticacion($pdo);

$datos = leerJson();
$id = validarId($datos['id'] ?? null);

$stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
$stmt->execute([$id, $usuario['id']]);
$contacto = $stmt->fetch();
if (!$contacto) {
    responder(false, 'Contacto no encontrado o no pertenece a tu cuenta.', [], 404);
}

$stmt = $pdo->prepare('DELETE FROM contactos WHERE id = ? AND usuario_id = ?');
$stmt->execute([$id, $usuario['id']]);

borrarImagen($contacto['foto']);

responder(true, 'Contacto eliminado correctamente');
