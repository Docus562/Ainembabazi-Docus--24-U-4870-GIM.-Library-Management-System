<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    if ($action === 'health') {
        respond(['ok' => true, 'service' => 'LibraTrack API']);
    }

    if ($action === 'books') {
        $stmt = $pdo->query("SELECT b.BookID, b.Title, b.ISBN, b.AvailableCopies,
            a.AuthorName, c.CategoryName
            FROM Books b
            LEFT JOIN Authors a ON a.AuthorID = b.AuthorID
            LEFT JOIN Categories c ON c.CategoryID = b.CategoryID
            ORDER BY b.Title ASC");
        respond(['data' => $stmt->fetchAll()]);
    }

    respond(['error' => 'Unknown API action'], 404);
} catch (Throwable $error) {
    respond(['error' => 'The API could not complete the request'], 500);
}
