<?php
require_once __DIR__ . '/config/db.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This worker must be run from the command line.\n");
}

$pdo->beginTransaction();
try {
    $expired = $pdo->query("
        SELECT bt.TransactionID, bt.BookID
        FROM booktransactions bt
        JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
        WHERE bt.TransactionType = 'Reserve'
          AND bt.Status = 'Active'
          AND td.ExpiryDate IS NOT NULL
          AND td.ExpiryDate < CURDATE()
        ORDER BY td.ExpiryDate ASC, bt.TransactionID ASC
        FOR UPDATE
    ")->fetchAll(PDO::FETCH_ASSOC);
    $processed = 0;

    foreach ($expired as $hold) {
        $update = $pdo->prepare("UPDATE booktransactions SET Status = 'Expired' WHERE TransactionID = ? AND Status = 'Active'");
        $update->execute([(int)$hold['TransactionID']]);
        if ($update->rowCount() !== 1) {
            continue;
        }

        $next = $pdo->prepare("
            SELECT TransactionID, MemberID FROM booktransactions
            WHERE BookID = ? AND TransactionType = 'Reserve' AND Status = 'Pending'
            ORDER BY TransactionDate ASC, TransactionID ASC LIMIT 1 FOR UPDATE
        ");
        $next->execute([(int)$hold['BookID']]);
        $nextHold = $next->fetch(PDO::FETCH_ASSOC);
        if ($nextHold) {
            $pdo->prepare("UPDATE booktransactions SET Status = 'Active' WHERE TransactionID = ?")->execute([(int)$nextHold['TransactionID']]);
            $expiryDate = date('Y-m-d', strtotime('+3 days'));
            $pdo->prepare("
                INSERT INTO transactiondetails (TransactionID, ExpiryDate, Remarks)
                VALUES (?, ?, 'Book held for pickup until expiration')
                ON DUPLICATE KEY UPDATE ExpiryDate = VALUES(ExpiryDate), Remarks = VALUES(Remarks)
            ")->execute([(int)$nextHold['TransactionID'], $expiryDate]);
            add_notification($pdo, [
                'member_id' => (int)$nextHold['MemberID'],
                'book_id' => (int)$hold['BookID'],
                'type' => 'reservation_ready',
                'title' => 'Reservation Ready for Pickup',
                'message' => 'A copy is now held for you. Please collect it by ' . date('M d, Y', strtotime($expiryDate)) . '.',
                'expires_at' => $expiryDate,
            ]);
            log_activity(
                $pdo,
                'Reservation Hold Activated',
                sprintf('Reservation #%d activated for Member ID %d on Book ID %d.', (int)$nextHold['TransactionID'], (int)$nextHold['MemberID'], (int)$hold['BookID']),
                ['name' => 'System', 'role' => 'system']
            );
        } else {
            $pdo->prepare("UPDATE books SET AvailableCopies = AvailableCopies + 1 WHERE BookID = ?")->execute([(int)$hold['BookID']]);
        }
        log_activity($pdo, 'Reservation Hold Expired', 'Expired reservation #' . (int)$hold['TransactionID'] . ' and processed the next queue position.');
        $processed++;
    }

    $booksWithWaitingReservations = $pdo->query("
        SELECT b.BookID
        FROM books b
        WHERE b.AvailableCopies > 0
          AND EXISTS (
              SELECT 1 FROM booktransactions bt
              WHERE bt.BookID = b.BookID
                AND bt.TransactionType = 'Reserve'
                AND bt.Status = 'Pending'
          )
        ORDER BY b.BookID ASC
    ")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($booksWithWaitingReservations as $bookId) {
        $bookLock = $pdo->prepare('SELECT AvailableCopies FROM books WHERE BookID = ? FOR UPDATE');
        $bookLock->execute([(int)$bookId]);
        $available = (int)$bookLock->fetchColumn();
        while ($available > 0) {
            $next = $pdo->prepare("
                SELECT TransactionID, MemberID FROM booktransactions
                WHERE BookID = ? AND TransactionType = 'Reserve' AND Status = 'Pending'
                ORDER BY TransactionDate ASC, TransactionID ASC LIMIT 1 FOR UPDATE
            ");
            $next->execute([(int)$bookId]);
            $nextHold = $next->fetch(PDO::FETCH_ASSOC);
            if (!$nextHold) {
                break;
            }

            $expiryDate = date('Y-m-d', strtotime('+3 days'));
            $pdo->prepare('UPDATE books SET AvailableCopies = AvailableCopies - 1 WHERE BookID = ? AND AvailableCopies > 0')->execute([(int)$bookId]);
            $pdo->prepare("UPDATE booktransactions SET Status = 'Active' WHERE TransactionID = ? AND Status = 'Pending'")->execute([(int)$nextHold['TransactionID']]);
            $pdo->prepare("
                INSERT INTO transactiondetails (TransactionID, ExpiryDate, Remarks)
                VALUES (?, ?, 'Book held for pickup until expiration')
                ON DUPLICATE KEY UPDATE ExpiryDate = VALUES(ExpiryDate), Remarks = VALUES(Remarks)
            ")->execute([(int)$nextHold['TransactionID'], $expiryDate]);
            add_notification($pdo, [
                'member_id' => (int)$nextHold['MemberID'],
                'book_id' => (int)$bookId,
                'type' => 'reservation_ready',
                'title' => 'Reservation Ready for Pickup',
                'message' => 'A copy is now held for you. Please collect it by ' . date('M d, Y', strtotime($expiryDate)) . '.',
                'expires_at' => $expiryDate,
            ]);
            log_activity(
                $pdo,
                'Reservation Hold Activated',
                sprintf('Reservation #%d activated for Member ID %d on Book ID %d.', (int)$nextHold['TransactionID'], (int)$nextHold['MemberID'], (int)$bookId),
                ['name' => 'System', 'role' => 'system']
            );
            $available--;
            $processed++;
        }
    }

    $pdo->commit();
    echo "Reservation holds expired and processed: {$processed}\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Reservation hold processing failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
