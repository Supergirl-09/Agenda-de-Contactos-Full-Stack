<?php
/**
 * PLANTILLA de credenciales.
 * 1. Copia este archivo como "credenciales.php" (misma carpeta).
 * 2. Escribe los datos de tu base de datos.
 * credenciales.php está en .gitignore para no publicar contraseñas en GitHub.
 *
 * También funciona con variables de entorno (Railway, Render, VPS).
 */
return [
    'host'   => getenv('DB_HOST') ?: 'mysql-equipo1.alwaysdata.net',
    'port'   => getenv('DB_PORT') ?: '3306',
    'dbname' => getenv('DB_NAME') ?: 'equipo1_agenda',
    'user'   => getenv('DB_USER') ?: 'equipo1',
    'pass'   => getenv('DB_PASS') ?: 'TU_CONTRASEÑA',
];
