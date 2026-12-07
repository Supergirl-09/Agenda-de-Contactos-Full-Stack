<?php
/**
 * POST /api/contactos/actualizar.php   (multipart/form-data + token)
 * Obligatorios: id, nombre, telefono. Opcionales: foto, apellido, email, direccion, notas.
 * Si no se envía foto se conserva la anterior.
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
$id = validarId($datos['id'] ?? null);

// El contacto debe existir y pertenecer al usuario autenticado
$stmt = $pdo->prepare('SELECT id, foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
$stmt->execute([$id, $usuario['id']]);
$actual = $stmt->fetch();
if (!$actual) {
    responder(false, 'Contacto no encontrado o no pertenece a tu cuenta.', [], 404);
}

$c = validarContacto($datos);

$fotoNueva = hayArchivo('foto') ? guardarImagen($_FILES['foto'], 'contactos') : null;
$fotoFinal = $fotoNueva !== null ? $fotoNueva : $actual['foto'];

try {
    $stmt = $pdo->prepare(
        'UPDATE contactos
            SET nombre = ?, apellido = ?, telefono = ?, email = ?, direccion = ?, notas = ?, foto = ?
          WHERE id = ? AND usuario_id = ?'
    );
    $stmt->execute([
        $c['nombre'],
        nuloSiVacio($c['apellido']),
        $c['telefono'],
        nuloSiVacio($c['email']),
        nuloSiVacio($c['direccion']),
        nuloSiVacio($c['notas']),
        $fotoFinal,
        $id,
        $usuario['id'],
    ]);
} catch (PDOException $e) {
    borrarImagen($fotoNueva);
    throw $e;
}

if ($fotoNueva !== null) {
    borrarImagen($actual['foto']);
}

$c['id'] = $id;
$c['foto'] = $fotoFinal;

responder(true, 'Contacto actualizado correctamente', ['data' => formatearContacto($c)]);

