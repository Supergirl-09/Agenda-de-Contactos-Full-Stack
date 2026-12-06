<?php
/**
 * Configuración CORS.
 * Se incluye al inicio de TODOS los endpoints para permitir peticiones
 * desde GitHub Pages (otro dominio) y responder el preflight OPTIONS.
 */

// Nunca mostrar errores internos de PHP/SQL al cliente (se registran en el log del servidor)
ini_set('display_errors', '0');
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
