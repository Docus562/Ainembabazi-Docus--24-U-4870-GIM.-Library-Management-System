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
        SELECT bt.TransactionID, td.DueDate, td.ExpiryDate,
               GREATEST(DATEDIFF(CURDATE(), td.DueDate), 0) AS DaysOverdue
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

    $fineAmount = null;
    if ((int)$activeBorrow['DaysOverdue'] > 0) {
        $fineAmount = (int)$activeBorrow['DaysOverdue'] * 5000;
        $checkoutId = (int)$activeBorrow['TransactionID'];
        $stmt = $pdo->prepare("UPDATE booktransactions SET Status = 'Overdue' WHERE TransactionID = ? AND Status = 'Active'");
        $stmt->execute([$checkoutId]);
        $stmt = $pdo->prepare("
            INSERT INTO fines (TransactionID, MemberID, Amount, Status) VALUES (?, ?, ?, 'Unpaid')
            ON DUPLICATE KEY UPDATE
                Status = IF(Amount < VALUES(Amount), 'Unpaid', Status),
                PaidAt = IF(Amount < VALUES(Amount), NULL, PaidAt),
                Amount = VALUES(Amount)
        ");
        $stmt->execute([$checkoutId, $memberId, $fineAmount]);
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
    $_SESSION['flash_success'] = $fineAmount !== null
        ? sprintf('Your return request is waiting for approval. An overdue fine of Shs %s is due at Shs 5,000 per day.', number_format($fineAmount))
        : 'Your return request has been submitted and is waiting for librarian approval.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = $e instanceof PDOException ? 'Unable to process the return request. Please try again.' : $e->getMessage();
}
header('Location: dashboard.php');
exit;
