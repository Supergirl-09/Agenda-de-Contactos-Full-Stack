<?php
/**
 * Conexión a MySQL/MariaDB mediante PDO.
 * Las credenciales se leen de credenciales.php (NO se sube a GitHub).
 * Copia credenciales.example.php como credenciales.php y llena tus datos.
 */

function conectarBD(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $archivo = __DIR__ . '/credenciales.php';
    if (!file_exists($archivo)) {
        error_log('[API Agenda] Falta el archivo config/credenciales.php');
        responder(false, 'El servidor no está configurado correctamente.', [], 500);
    }
    $c = require $archivo;

    try {
        $dsn = 'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';dbname=' . $c['dbname'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errores como excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // sentencias preparadas reales
        ]);
    } catch (PDOException $e) {
        // El detalle del error queda en el log; el cliente recibe un mensaje genérico
        error_log('[API Agenda] Error de conexión: ' . $e->getMessage());
        responder(false, 'No se pudo conectar a la base de datos.', [], 500);
    }
    return $pdo;
}
