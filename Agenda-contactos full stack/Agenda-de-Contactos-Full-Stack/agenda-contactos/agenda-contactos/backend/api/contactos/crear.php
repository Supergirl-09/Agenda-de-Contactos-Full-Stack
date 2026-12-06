<?php
/**
 * POST /api/contactos/crear.php   (multipart/form-data + token)
 * Obligatorios: nombre, telefono, foto. Opcionales: apellido, email, direccion, notas.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/utils.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
verificarTamanoPeticion();

$pdo = conectarBD();
$usuario = requerirAutenticacion($pdo);

$c = validarContacto(leerFormulario());

if (!hayArchivo('foto')) {
    responder(false, 'La foto del contacto es obligatoria.', [], 400);
}
$foto = guardarImagen($_FILES['foto'], 'contactos');

try {
    $stmt = $pdo->prepare(
        'INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $usuario['id'],
        $c['nombre'],
        nuloSiVacio($c['apellido']),
        $c['telefono'],
        nuloSiVacio($c['email']),
        nuloSiVacio($c['direccion']),
        nuloSiVacio($c['notas']),
        $foto,
    ]);
} catch (PDOException $e) {
    borrarImagen($foto); // no dejar imágenes huérfanas
    throw $e;
}

$c['id'] = (int)$pdo->lastInsertId();
$c['foto'] = $foto;

responder(true, 'Contacto creado correctamente', ['data' => formatearContacto($c)]);
