<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$memberId = require_active_member($pdo);
$stmt = $pdo->prepare("
    SELECT bt.TransactionID, bt.TransactionType, bt.Status, bt.TransactionDate,
           b.Title, b.TotalCopies, td.ExpiryDate, td.DueDate, td.Remarks,
           CASE
               WHEN bt.TransactionType = 'Reserve' AND bt.Status = 'Pending' THEN (
                   SELECT COUNT(*) + 1
                   FROM booktransactions ahead
                   WHERE ahead.BookID = bt.BookID
                     AND ahead.TransactionType = 'Reserve'
                     AND ahead.Status = 'Pending'
                     AND (
                         ahead.TransactionDate < bt.TransactionDate
                         OR (ahead.TransactionDate = bt.TransactionDate AND ahead.TransactionID < bt.TransactionID)
                     )
               )
               ELSE NULL
           END AS QueuePosition
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.MemberID = ?
      AND bt.TransactionType IN ('Check Out', 'Reserve')
      AND (
          bt.Status IN ('Pending', 'Active')
          OR (
              bt.TransactionType = 'Check Out'
              AND bt.Status = 'Cancelled'
              AND td.Remarks IN ('Borrow request rejected by staff', 'Borrow request cancelled by member')
          )
      )
    ORDER BY bt.TransactionDate DESC, bt.TransactionID DESC
");
$stmt->execute([$memberId]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($requests as &$request) {
    if ($request['TransactionType'] === 'Reserve' && $request['Status'] === 'Pending') {
        $copiesPerLoanCycle = max(1, (int)$request['TotalCopies']);
        $request['EstimatedWaitDays'] = (int)ceil((int)$request['QueuePosition'] / $copiesPerLoanCycle) * 7;
    }
}
unset($request);
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero admin-hero"><div class="container page-hero-content reveal"><span class="section-tag light-tag">Member Account</span><h1>My Requests</h1><p>Track borrow decisions, pending requests, reservations and pickup holds.</p></div></section>
<section class="admin-page"><div class="container">
    <?php foreach (['flash_error' => 'alert-error', 'flash_success' => 'alert-success'] as $key => $class): ?>
        <?php if (!empty($_SESSION[$key])): ?><div class="alert <?= $class ?>"><?= htmlspecialchars($_SESSION[$key]) ?></div><?php unset($_SESSION[$key]); endif; ?>
    <?php endforeach; ?>
    <section class="admin-panel admin-list-panel">
        <div class="panel-head"><div><span class="section-tag">Requests</span><h2>Borrow Requests and Holds</h2></div><a class="btn btn-outline" href="dashboard.php">Dashboard</a></div>
        <div class="admin-book-list">
            <?php if (!$requests): ?><div class="empty-state"><h3>No requests to display</h3><p>Your pending requests, librarian decisions and active pickup holds will appear here.</p></div>
            <?php else: foreach ($requests as $request): ?>
                <div class="admin-book-row">
                    <div class="admin-book-info">
                        <span class="admin-book-title"><?= htmlspecialchars($request['Title']) ?></span>
                        <span class="admin-book-meta">
                            <?= htmlspecialchars($request['TransactionType']) ?> ·
                            <?= htmlspecialchars(
                                $request['Status'] === 'Active' && $request['TransactionType'] === 'Check Out'
                                    ? 'Approved'
                                    : ($request['Status'] === 'Cancelled' && $request['Remarks'] === 'Borrow request rejected by staff'
                                        ? 'Declined'
                                        : ($request['Status'] === 'Cancelled' && $request['Remarks'] === 'Borrow request cancelled by member'
                                            ? 'Cancelled by you'
                                            : $request['Status']))
                            ) ?>
                            · <?= date('M d, Y', strtotime($request['TransactionDate'])) ?>
                        </span>
                        <?php if ($request['TransactionType'] === 'Check Out' && $request['Status'] === 'Active' && $request['DueDate']): ?>
                            <span class="admin-book-meta">Your approved loan is active. Due <?= date('M d, Y', strtotime($request['DueDate'])) ?>.</span>
                        <?php elseif ($request['TransactionType'] === 'Check Out' && $request['Status'] === 'Cancelled' && $request['Remarks'] === 'Borrow request rejected by staff'): ?>
                            <span class="admin-book-meta">The librarian declined this request. Check Notifications for the decision message.</span>
                        <?php elseif ($request['Status'] === 'Pending' && $request['TransactionType'] === 'Check Out'): ?>
                            <span class="admin-book-meta">Waiting for librarian approval.</span>
                        <?php endif; ?>
                        <?php if ($request['TransactionType'] === 'Reserve' && $request['Status'] === 'Pending'): ?>
                            <?php $aheadCount = max(0, (int)$request['QueuePosition'] - 1); ?>
                            <span class="admin-book-meta">
                                Queue position #<?= (int)$request['QueuePosition'] ?> ·
                                <?= $aheadCount ?> <?= $aheadCount === 1 ? 'request' : 'requests' ?> ahead of you.
                            </span>
                            <span class="admin-book-meta">Estimated wait: about <?= (int)$request['EstimatedWaitDays'] ?> days, based on the 7-day loan period and copy count.</span>
                        <?php elseif ($request['TransactionType'] === 'Reserve' && $request['Status'] === 'Active'): ?>
                            <span class="admin-book-meta">Ready for pickup. Please collect your reserved copy before the deadline.</span>
                        <?php endif; ?>
                        <?php if ($request['Status'] === 'Active' && $request['TransactionType'] === 'Reserve' && $request['ExpiryDate']): ?>
                            <span class="admin-book-meta">Pickup by <?= date('M d, Y', strtotime($request['ExpiryDate'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if ($request['Status'] === 'Pending' || ($request['Status'] === 'Active' && $request['TransactionType'] === 'Reserve')): ?>
                            <form method="POST" action="cancel_request.php" onsubmit="return confirm('Cancel this request or release this pickup hold?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="transaction_id" value="<?= (int)$request['TransactionID'] ?>">
                                <button class="btn btn-outline btn-small" type="submit">
                                    <?= $request['TransactionType'] === 'Check Out' ? 'Cancel Pending Request' : 'Cancel Reservation' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </section>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
