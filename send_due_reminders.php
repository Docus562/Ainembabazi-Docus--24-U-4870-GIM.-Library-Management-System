<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT 
            bt.TransactionID,
            bt.MemberID,
            bt.BookID,
            b.Title,
            td.DueDate,
            DATEDIFF(td.DueDate, CURDATE()) AS DaysLeft,
            DATEDIFF(CURDATE(), td.DueDate) AS DaysOverdue
        FROM booktransactions bt
        JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
        JOIN books b ON b.BookID = bt.BookID
        WHERE bt.TransactionType = 'Check Out'
          AND bt.Status IN ('Active', 'Overdue')
          AND (
              DATEDIFF(td.DueDate, CURDATE()) <= 3
              OR bt.Status = 'Overdue'
          )
        ORDER BY bt.MemberID, bt.BookID
    ");
    $stmt->execute();
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $created = 0;

    foreach ($loans as $loan) {
        $memberId = (int)$loan['MemberID'];
        $bookId = (int)$loan['BookID'];
        $daysLeft = (int)$loan['DaysLeft'];
        $daysOverdue = (int)$loan['DaysOverdue'];

        $type = $daysOverdue > 0 ? 'overdue' : 'due_soon';
        $title = $daysOverdue > 0 ? 'Overdue Book Notice' : 'Due Soon Reminder';

        $checkExisting = $pdo->prepare("
            SELECT 1 FROM notifications
            WHERE MemberID = ?
              AND RelatedBookID = ?
              AND Type = ?
              AND CreatedAt >= DATE_SUB(NOW(), INTERVAL 2 DAY)
            LIMIT 1
        ");
        $checkExisting->execute([$memberId, $bookId, $type]);
        if ($checkExisting->fetchColumn()) {
            continue;
        }

        $message = $daysOverdue > 0
            ? sprintf('Your copy of %s is overdue by %d day(s). Please return it or contact the library desk immediately.', $loan['Title'], $daysOverdue)
            : sprintf('Your copy of %s is due in %d day(s). Please plan your return in time.', $loan['Title'], max($daysLeft, 0));

        add_notification($pdo, [
            'member_id' => $memberId,
            'book_id' => $bookId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);

        log_activity(
            $pdo,
            $daysOverdue > 0 ? 'Overdue Reminder Sent' : 'Due Date Reminder Sent',
            sprintf('Auto-notification sent to Member ID %d for %s.', $memberId, $loan['Title']),
            ['name' => 'System', 'role' => 'system']
        );

        $created++;
    }

    $pdo->commit();
    echo "Notifications generated: {$created}\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo 'Reminder generation failed: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
