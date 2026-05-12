<?php
// Si está en Railway usa variables de entorno,
// si está en local (XAMPP) usa los valores por defecto
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'estacion_climatica');
define('DB_PORT', getenv('DB_PORT') ?: 3306);

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(['error' => 'DB Error: ' . $conn->connect_error]));
    }
    $conn->set_charset('utf8');
    return $conn;
}
