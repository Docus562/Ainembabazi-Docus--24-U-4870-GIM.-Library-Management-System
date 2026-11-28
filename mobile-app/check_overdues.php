<?php
// Run from the project root with PHP or through run_library_jobs.bat.
require_once __DIR__ . '/config/db.php';

try {
    $pdo->beginTransaction();

    // Process overdue loans unless a renewal request is still awaiting approval.
    $stmt = $pdo->prepare("
        SELECT bt.TransactionID, bt.MemberID, bt.BookID, td.DueDate,
               DATEDIFF(CURDATE(), td.DueDate) AS DaysOverdue
        FROM booktransactions bt
        JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
        WHERE bt.TransactionType = 'Check Out'
          AND bt.Status IN ('Active', 'Overdue')
          AND td.DueDate < CURDATE()
                    AND NOT EXISTS (
                            SELECT 1
                            FROM booktransactions renewal
                            WHERE renewal.MemberID = bt.MemberID
                                AND renewal.BookID = bt.BookID
                                AND renewal.TransactionType = 'Renew'
                                AND renewal.Status = 'Pending'
                    )
        FOR UPDATE
    ");
    $stmt->execute();
    $overdueLoans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $updatedCount = 0;
    $finePerDay = 5000;

    foreach ($overdueLoans as $loan) {
        $txId = (int)$loan['TransactionID'];
        $memberId = (int)$loan['MemberID'];
        $daysOverdue = (int)$loan['DaysOverdue'];
        $fineAmount = $daysOverdue * $finePerDay;

        // A. Flag Transaction as Overdue
        $updateTx = $pdo->prepare("UPDATE booktransactions SET Status = 'Overdue' WHERE TransactionID = ?");
        $updateTx->execute([$txId]);

        $fineStmt = $pdo->prepare('SELECT FineID, Amount, Status FROM fines WHERE TransactionID = ? ORDER BY FineID ASC LIMIT 1 FOR UPDATE');
        $fineStmt->execute([$txId]);
        $existingFine = $fineStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existingFine) {
            $fineStmt = $pdo->prepare("
                INSERT INTO fines (TransactionID, MemberID, Amount, Status)
                VALUES (?, ?, ?, 'Unpaid')
            ");
            $fineStmt->execute([$txId, $memberId, $fineAmount]);
            add_notification($pdo, [
                'member_id' => $memberId,
                'book_id' => (int)$loan['BookID'],
                'type' => 'overdue',
                'title' => 'Overdue Fine Issued',
                'message' => sprintf(
                    'Your loan is %d day(s) overdue. A fine of Shs %s has been issued at Shs 5,000 per late day. Borrowing is restricted for six months from the issue date.',
                    $daysOverdue,
                    number_format($fineAmount)
                ),
            ]);
        } elseif ((int)$existingFine['Amount'] !== $fineAmount) {
            $fineStmt = $pdo->prepare("
                UPDATE fines
                SET Amount = ?,
                    Status = CASE WHEN ? > Amount THEN 'Unpaid' ELSE Status END,
                    PaidAt = CASE WHEN ? > Amount THEN NULL ELSE PaidAt END
                WHERE FineID = ?
            ");
            $fineStmt->execute([$fineAmount, $fineAmount, $fineAmount, (int)$existingFine['FineID']]);
        }

        log_activity(
            $pdo,
            'Loan Marked Overdue',
            sprintf('Checkout #%d for Member ID %d is %d day(s) overdue; fine is Shs %s at Shs 5,000 per day.', $txId, $memberId, $daysOverdue, number_format($fineAmount)),
            ['name' => 'System', 'role' => 'system']
        );

        $updatedCount++;
    }

    $pdo->commit();
    echo "Overdue processor executed successfully. Total loans flagged/updated: {$updatedCount}\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error processing overdue loans: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}