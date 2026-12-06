<?php
/**
 * Validación del token propietario.
 * Lee el header "Authorization: Bearer TOKEN", busca el token en la tabla
 * usuarios y verifica que token_expiracion sea mayor a la fecha/hora actual.
 */

function obtenerTokenBearer(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    // Algunos hostings con Apache no pasan el header a $_SERVER
    if ($header === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $nombre => $valor) {
            if (strcasecmp($nombre, 'Authorization') === 0) {
                $header = $valor;
                break;
            }
        }
    }

    if (preg_match('/^Bearer\s+(\S{1,255})$/i', trim($header), $m)) {
        return $m[1];
    }
    return null;
}

/**
 * Exige un token válido. Devuelve el usuario autenticado (id, nombre_de_usuario, foto).
 * Si el token falta, no existe o expiró, responde success:false y termina.
 */
function requerirAutenticacion(PDO $pdo): array
{
    $token = obtenerTokenBearer();
    if ($token === null) {
        responder(false, 'Acceso denegado: token no proporcionado. Inicia sesión.', [], 401);
    }

    $stmt = $pdo->prepare(
        'SELECT id, nombre_de_usuario, foto, fecha_registro
           FROM usuarios
          WHERE token = ? AND token_expiracion > NOW()
          LIMIT 1'
    );
    $stmt->execute([$token]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        responder(false, 'Token inválido o expirado. Inicia sesión nuevamente.', [], 401);
    }

    $usuario['id'] = (int)$usuario['id'];
    return $usuario;
}
