<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$memberId = require_active_member($pdo);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Return requests must be submitted using the dashboard form.');
    }
    require_valid_csrf_token();
    $bookId = (int)($_POST['book_id'] ?? 0);
    if ($bookId <= 0) {
        throw new RuntimeException('Invalid borrowed book selection.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        SELECT bt.TransactionID, td.DueDate, td.ExpiryDate
        FROM booktransactions bt
        JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
        WHERE bt.MemberID = ? AND bt.BookID = ?
          AND bt.TransactionType = 'Check Out' AND bt.Status IN ('Active', 'Overdue')
        ORDER BY bt.TransactionID DESC LIMIT 1 FOR UPDATE
    ");
    $stmt->execute([$memberId, $bookId]);
    $activeBorrow = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$activeBorrow) {
        throw new RuntimeException('You can only return a book that is currently checked out to you.');
    }

    $pendingRenewalStmt = $pdo->prepare("SELECT 1 FROM booktransactions WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Renew' AND Status = 'Pending' LIMIT 1");
    $pendingRenewalStmt->execute([$memberId, $bookId]);
    if ($pendingRenewalStmt->fetchColumn()) {
        throw new RuntimeException('A renewal request is awaiting librarian approval. Wait for the decision before requesting a return.');
    }

    $stmt = $pdo->prepare("SELECT 1 FROM booktransactions WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Return' AND Status = 'Pending' LIMIT 1");
    $stmt->execute([$memberId, $bookId]);
    if ($stmt->fetchColumn()) {
        throw new RuntimeException("Your return request is already awaiting the librarian's approval.");
    }

    $reviewStmt = $pdo->prepare('SELECT 1 FROM reviews WHERE MemberID = ? AND BookID = ? LIMIT 1');
    $reviewStmt->execute([$memberId, $bookId]);
    if (!$reviewStmt->fetchColumn()) {
        throw new RuntimeException('Please submit a review for this book before requesting its return.');
    }

    $stmt = $pdo->prepare("INSERT INTO booktransactions (TransactionType, TransactionDate, BookID, MemberID, Status) VALUES ('Return', NOW(), ?, ?, 'Pending')");
    $stmt->execute([$bookId, $memberId]);
    $returnId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare("
        INSERT INTO transactiondetails (TransactionID, DueDate, ExpiryDate, RenewCount, Remarks)
        VALUES (?, ?, ?, 0, 'Return request awaiting librarian approval')
    ");
    $stmt->execute([$returnId, $activeBorrow['DueDate'], $activeBorrow['ExpiryDate']]);
    $pdo->commit();
    log_activity($pdo, 'Return Requested', 'Return request for book ID ' . $bookId);
    $_SESSION['flash_success'] = 'Your return request has been submitted and is waiting for librarian approval.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = $e instanceof PDOException ? 'Unable to process the return request. Please try again.' : $e->getMessage();
}
header('Location: dashboard.php');
exit;
