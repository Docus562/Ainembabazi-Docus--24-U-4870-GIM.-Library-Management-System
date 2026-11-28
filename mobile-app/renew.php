<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$memberId = require_active_member($pdo);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: dashboard.php');
        exit;
    }
    require_valid_csrf_token();
    $bookId = (int)($_POST['book_id'] ?? 0);
    if ($bookId <= 0) {
        throw new RuntimeException('Select a valid loan to renew.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        SELECT bt.TransactionID, td.DueDate, td.RenewCount
        FROM booktransactions bt
        JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
        WHERE bt.MemberID = ? AND bt.BookID = ? AND bt.TransactionType = 'Check Out'
          AND bt.Status = 'Active' AND td.ReturnDate IS NULL
        ORDER BY bt.TransactionID DESC LIMIT 1 FOR UPDATE
    ");
    $stmt->execute([$memberId, $bookId]);
    $loan = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$loan) {
        throw new RuntimeException('No active, renewable loan was found for that book.');
    }
    if (empty($loan['DueDate']) || strtotime($loan['DueDate']) < strtotime(date('Y-m-d'))) {
        throw new RuntimeException('Overdue loans cannot be renewed.');
    }
    if ((int)$loan['RenewCount'] >= 1) {
        throw new RuntimeException('This loan has already been renewed.');
    }

    $stmt = $pdo->prepare("
        SELECT 1 FROM booktransactions
        WHERE MemberID = ? AND BookID = ? AND Status = 'Pending'
          AND TransactionType IN ('Renew', 'Return')
        LIMIT 1 FOR UPDATE
    ");
    $stmt->execute([$memberId, $bookId]);
    if ($stmt->fetchColumn()) {
        throw new RuntimeException('A renewal or return request is already awaiting review for this loan.');
    }

    $stmt = $pdo->prepare("INSERT INTO booktransactions (TransactionType, TransactionDate, BookID, MemberID, Status) VALUES ('Renew', NOW(), ?, ?, 'Pending')");
    $stmt->execute([$bookId, $memberId]);
    $requestId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare("
        INSERT INTO transactiondetails (TransactionID, DueDate, RenewCount, Remarks)
        VALUES (?, ?, 0, 'Renewal request awaiting librarian approval')
    ");
    $stmt->execute([$requestId, $loan['DueDate']]);
    $pdo->commit();
    log_activity($pdo, 'Renewal Requested', 'Member requested renewal for book ID ' . $bookId);
    $_SESSION['flash_success'] = 'Your renewal request has been submitted for librarian approval.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = $e instanceof PDOException ? 'Unable to submit the renewal request. Please try again.' : $e->getMessage();
}
header('Location: dashboard.php');
exit;
