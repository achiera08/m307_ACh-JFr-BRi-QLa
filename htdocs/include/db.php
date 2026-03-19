<?php

$dbHost = getenv('DB_HOST') ?: 'db';
$dbPort = (int) (getenv('DB_PORT') ?: 3306);
$dbName = getenv('DB_NAME') ?: 'n307';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPassword = getenv('DB_PASSWORD') ?: '';

mysqli_report(MYSQLI_REPORT_OFF);

$db = @new mysqli($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);

if ($db->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error' => 'Datenbankverbindung fehlgeschlagen: ' . $db->connect_error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$db->set_charset('utf8mb4');