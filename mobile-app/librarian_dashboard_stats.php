<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied.']);
    exit;
}

try {
    $overdueTitles = $pdo->query("
        SELECT b.Title, COUNT(*) AS OverdueCount
        FROM booktransactions bt
        JOIN books b ON b.BookID = bt.BookID
        JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
        WHERE COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out'
          AND bt.Status IN ('Active', 'Overdue')
          AND td.DueDate < CURDATE()
          AND td.ReturnDate IS NULL
        GROUP BY b.BookID, b.Title
        ORDER BY OverdueCount DESC, b.Title ASC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);

    $popularTitles = $pdo->query("
        SELECT b.Title, COUNT(*) AS CheckoutCount
        FROM booktransactions bt
        JOIN books b ON b.BookID = bt.BookID
        WHERE COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out'
          AND bt.Status IN ('Active', 'Overdue', 'Completed')
        GROUP BY b.BookID, b.Title
        ORDER BY CheckoutCount DESC, b.Title ASC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);

    $monthlyRows = $pdo->query("
        SELECT DATE_FORMAT(bt.TransactionDate, '%Y-%m') AS MonthKey, COUNT(*) AS CheckoutCount
        FROM booktransactions bt
        WHERE COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out'
          AND bt.Status IN ('Active', 'Overdue', 'Completed')
          AND bt.TransactionDate >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
        GROUP BY MonthKey
        ORDER BY MonthKey ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $monthlyCounts = array_column($monthlyRows, 'CheckoutCount', 'MonthKey');

    $months = [];
    $checkoutCounts = [];
    $monthCursor = (new DateTimeImmutable('first day of this month'))->modify('-5 months');
    for ($monthOffset = 0; $monthOffset < 6; $monthOffset++) {
        $monthKey = $monthCursor->format('Y-m');
        $months[] = $monthCursor->format('M Y');
        $checkoutCounts[] = (int)($monthlyCounts[$monthKey] ?? 0);
        $monthCursor = $monthCursor->modify('+1 month');
    }

    echo json_encode([
        'overdue' => [
            'labels' => array_column($overdueTitles, 'Title'),
            'values' => array_map('intval', array_column($overdueTitles, 'OverdueCount')),
        ],
        'popular' => [
            'labels' => array_column($popularTitles, 'Title'),
            'values' => array_map('intval', array_column($popularTitles, 'CheckoutCount')),
        ],
        'circulation' => [
            'labels' => $months,
            'values' => $checkoutCounts,
        ],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load dashboard chart data.']);
}
