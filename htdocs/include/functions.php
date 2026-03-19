<?php

function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function errorResponse(string $message, int $statusCode = 400): void
{
    jsonResponse([
        'success' => false,
        'error'   => $message,
    ], $statusCode);
}

function successResponse(array $data = [], string $message = 'Erfolg'): void
{
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ]);
}

function sanitize(mixed $input): string
{
    return htmlspecialchars(trim((string) $input), ENT_QUOTES, 'UTF-8');
}

function authenticate(mysqli $db, string $name): array|false
{
    $stmt = $db->prepare('SELECT id, name FROM users WHERE name = ?');

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $name);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc() ?: false;
}
