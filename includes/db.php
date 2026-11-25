<?php
// Databaseverbinding voor de Docker-omgeving.
$host = getenv('WORDPRESS_DB_HOST') ?: 'db';
$db   = 'oudegracht';
$user = getenv('WORDPRESS_DB_USER') ?: 'wordpress';
$pass = getenv('WORDPRESS_DB_PASSWORD') ?: 'secret123';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli($host, $user, $pass, $db);
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit(json_encode(['fout' => 'Geen databaseverbinding']));
}
