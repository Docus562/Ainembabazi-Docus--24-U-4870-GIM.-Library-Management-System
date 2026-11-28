<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$memberId = require_active_member($pdo);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Book requests must be submitted using the request form.');
    }
    require_valid_csrf_token();
    $bookId = (int)($_POST['book_id'] ?? 0);
    $action = strtolower(trim($_POST['action'] ?? ''));
    if ($bookId <= 0 || !in_array($action, ['borrow', 'reserve'], true)) {
        throw new RuntimeException('Invalid book request.');
    }

    $pdo->beginTransaction();
    if ($action === 'borrow') {
        $openBorrowingMessage = member_open_borrowing_message($pdo, $memberId);
        if ($openBorrowingMessage !== null) {
            throw new RuntimeException($openBorrowingMessage);
        }
    }

    $overdueBlockMessage = member_overdue_borrowing_block_message($pdo, $memberId);
    if ($overdueBlockMessage !== null) {
        throw new RuntimeException($overdueBlockMessage);
    }
    if ($action === 'borrow') {
        $restrictionMessage = member_borrowing_restriction_message($pdo, $memberId);
        if ($restrictionMessage !== null) {
            throw new RuntimeException($restrictionMessage);
        }
    }

    $stmt = $pdo->prepare('SELECT BookID, Title, AvailableCopies FROM books WHERE BookID = ? FOR UPDATE');
    $stmt->execute([$bookId]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$book) {
        throw new RuntimeException('The selected book was not found.');
    }

    $activeRequest = $pdo->prepare("
        SELECT TransactionType, Status FROM booktransactions
        WHERE MemberID = ? AND BookID = ? AND
          ((TransactionType = 'Check Out' AND Status IN ('Pending', 'Active', 'Overdue'))
           OR (TransactionType = 'Reserve' AND Status IN ('Pending', 'Active')))
        ORDER BY TransactionID DESC LIMIT 1 FOR UPDATE
    ");
    $activeRequest->execute([$memberId, $bookId]);
    if ($activeRequest->fetch(PDO::FETCH_ASSOC)) {
        throw new RuntimeException('You already have an active loan, borrow request, or reservation for this title.');
    }

    if ($action === 'borrow' && (int)$book['AvailableCopies'] <= 0) {
        throw new RuntimeException('This book is currently unavailable. Join its reservation queue instead.');
    }
    if ($action === 'reserve' && (int)$book['AvailableCopies'] > 0) {
        throw new RuntimeException('A copy is currently available. Submit a borrow request instead.');
    }

    $type = $action === 'borrow' ? 'Check Out' : 'Reserve';
    $stmt = $pdo->prepare("INSERT INTO booktransactions (TransactionType, TransactionDate, BookID, MemberID, Status) VALUES (?, NOW(), ?, ?, 'Pending')");
    $stmt->execute([$type, $bookId, $memberId]);
    $transactionId = (int)$pdo->lastInsertId();
    $remarks = $action === 'borrow' ? 'Borrow request awaiting librarian approval' : 'Reservation request waiting in pickup queue';
    $stmt = $pdo->prepare("INSERT INTO transactiondetails (TransactionID, DueDate, ExpiryDate, RenewCount, Remarks) VALUES (?, ?, NULL, 0, ?)");
    $stmt->execute([$transactionId, date('Y-m-d', strtotime('+7 days')), $remarks]);

    log_activity($pdo, ucfirst($action) . ' Request', $type . ' request for book: ' . $book['Title']);
    $pdo->commit();
    $_SESSION['flash_success'] = $action === 'borrow'
        ? 'Your borrow request is pending librarian approval.'
        : 'You joined the reservation queue. We will notify you when a copy is held for pickup.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = $e instanceof PDOException ? 'Unable to complete the book request. Please try again.' : $e->getMessage();
}
$returnBookId = isset($bookId) && $bookId > 0 ? $bookId : 0;
header('Location: ' . ($returnBookId > 0 ? 'book_details.php?id=' . $returnBookId : 'books.php'));
exit;
