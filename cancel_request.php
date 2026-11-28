<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$memberId = require_active_member($pdo);
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Submit the request cancellation form to continue.');
    }
    require_valid_csrf_token();
    $transactionId = (int)($_POST['transaction_id'] ?? 0);
    if ($transactionId <= 0) {
        throw new RuntimeException('Select a valid request.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        SELECT TransactionID, BookID, TransactionType, Status
        FROM booktransactions
        WHERE TransactionID = ? AND MemberID = ?
          AND TransactionType IN ('Check Out', 'Reserve')
          AND Status IN ('Pending', 'Active')
        FOR UPDATE
    ");
    $stmt->execute([$transactionId, $memberId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$request || !($request['Status'] === 'Pending' || ($request['TransactionType'] === 'Reserve' && $request['Status'] === 'Active'))) {
        throw new RuntimeException('That request can no longer be cancelled.');
    }
    $stmt = $pdo->prepare("UPDATE booktransactions SET Status = 'Cancelled' WHERE TransactionID = ?");
    $stmt->execute([$transactionId]);
    if ($request['TransactionType'] === 'Check Out') {
        $pdo->prepare("UPDATE transactiondetails SET Remarks = 'Borrow request cancelled by member' WHERE TransactionID = ?")
            ->execute([$transactionId]);
    }

    if ($request['TransactionType'] === 'Reserve' && $request['Status'] === 'Active') {
        $nextStmt = $pdo->prepare("
            SELECT TransactionID, MemberID FROM booktransactions
            WHERE BookID = ? AND TransactionType = 'Reserve' AND Status = 'Pending'
            ORDER BY TransactionDate ASC, TransactionID ASC LIMIT 1 FOR UPDATE
        ");
        $nextStmt->execute([(int)$request['BookID']]);
        $next = $nextStmt->fetch(PDO::FETCH_ASSOC);
        if ($next) {
            $pdo->prepare("UPDATE booktransactions SET Status = 'Active' WHERE TransactionID = ?")->execute([(int)$next['TransactionID']]);
            $expiryDate = date('Y-m-d', strtotime('+3 days'));
            $pdo->prepare("
                INSERT INTO transactiondetails (TransactionID, ExpiryDate, Remarks)
                VALUES (?, ?, 'Book held for pickup until expiration')
                ON DUPLICATE KEY UPDATE ExpiryDate = VALUES(ExpiryDate), Remarks = VALUES(Remarks)
            ")->execute([(int)$next['TransactionID'], $expiryDate]);
            add_notification($pdo, [
                'member_id' => (int)$next['MemberID'],
                'book_id' => (int)$request['BookID'],
                'type' => 'reservation_ready',
                'title' => 'Reservation Ready for Pickup',
                'message' => 'A copy is now held for you. Please collect it by ' . date('M d, Y', strtotime($expiryDate)) . '.',
                'expires_at' => $expiryDate,
            ]);
        } else {
            $pdo->prepare('UPDATE books SET AvailableCopies = AvailableCopies + 1 WHERE BookID = ?')->execute([(int)$request['BookID']]);
        }
    }
    $pdo->commit();
    log_activity($pdo, 'Library Request Cancelled', 'Member cancelled request #' . $transactionId . '.');
    $_SESSION['flash_success'] = 'The request was cancelled.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = $e instanceof PDOException ? 'Unable to cancel the request. Please try again.' : $e->getMessage();
}
header('Location: my_requests.php');
exit;
