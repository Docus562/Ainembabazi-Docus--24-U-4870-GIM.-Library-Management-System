<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_transaction'])) {
    try {
        require_valid_csrf_token();
        $transactionId = (int)($_POST['transaction_id'] ?? 0);
        if ($transactionId <= 0) {
            throw new RuntimeException('Select a valid transaction to delete.');
        }

        $pdo->beginTransaction();
        $transactionStmt = $pdo->prepare('SELECT TransactionID, TransactionType, Status, BookID FROM booktransactions WHERE TransactionID = ? FOR UPDATE');
        $transactionStmt->execute([$transactionId]);
        $transaction = $transactionStmt->fetch(PDO::FETCH_ASSOC);
        if (!$transaction) {
            throw new RuntimeException('Transaction not found or already deleted.');
        }
        if (!in_array($transaction['Status'], ['Pending', 'Cancelled', 'Expired', 'Completed'], true)) {
            throw new RuntimeException('Only pending, cancelled, expired, or completed transactions can be deleted. Active and overdue loans are protected.');
        }

        $fineStmt = $pdo->prepare('SELECT 1 FROM fines WHERE TransactionID = ? LIMIT 1 FOR UPDATE');
        $fineStmt->execute([$transactionId]);
        if ($fineStmt->fetchColumn()) {
            throw new RuntimeException('This transaction has a linked fine and cannot be deleted.');
        }

        $deleteStmt = $pdo->prepare('DELETE FROM booktransactions WHERE TransactionID = ?');
        $deleteStmt->execute([$transactionId]);
        log_activity(
            $pdo,
            'Transaction Deleted',
            sprintf('Deleted %s transaction #%d for Book ID %d.', $transaction['TransactionType'], $transactionId, (int)$transaction['BookID'])
        );
        $pdo->commit();
        $success = 'Transaction deleted.';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $error instanceof PDOException ? 'Unable to delete the transaction. Please try again.' : $error->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fulfill_hold'])) {
    try {
        require_valid_csrf_token();
        $holdId = (int)($_POST['hold_id'] ?? 0);
        if ($holdId <= 0) {
            throw new RuntimeException('Select a valid reservation hold.');
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            SELECT bt.TransactionID, bt.MemberID, bt.BookID, b.Title, td.ExpiryDate, m.IsActive
            FROM booktransactions bt
            JOIN books b ON b.BookID = bt.BookID
            JOIN members m ON m.MemberID = bt.MemberID
            LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
            WHERE bt.TransactionID = ? AND bt.TransactionType = 'Reserve' AND bt.Status = 'Active'
            FOR UPDATE
        ");
        $stmt->execute([$holdId]);
        $hold = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$hold || (int)$hold['IsActive'] !== 1 || empty($hold['ExpiryDate']) || $hold['ExpiryDate'] < date('Y-m-d')) {
            throw new RuntimeException('This hold is expired, inactive or no longer available.');
        }
        $openBorrowingMessage = member_open_borrowing_message($pdo, (int)$hold['MemberID']);
        if ($openBorrowingMessage !== null) {
            throw new RuntimeException($openBorrowingMessage);
        }

        $restrictionMessage = member_borrowing_restriction_message($pdo, (int)$hold['MemberID']);
        if ($restrictionMessage !== null) {
            throw new RuntimeException($restrictionMessage);
        }

        $pdo->prepare("UPDATE booktransactions SET Status = 'Completed' WHERE TransactionID = ?")->execute([$holdId]);
        $pdo->prepare("
            INSERT INTO booktransactions (TransactionType, TransactionDate, BookID, MemberID, Status)
            VALUES ('Check Out', NOW(), ?, ?, 'Active')
        ")->execute([(int)$hold['BookID'], (int)$hold['MemberID']]);
        $checkoutId = (int)$pdo->lastInsertId();
        $dueDate = date('Y-m-d', strtotime('+7 days'));
        $pdo->prepare("
            INSERT INTO transactiondetails (TransactionID, DueDate, ExpiryDate, RenewCount, Remarks)
            VALUES (?, ?, NULL, 0, 'Checkout from reservation hold')
        ")->execute([$checkoutId, $dueDate]);
        $pdo->commit();
        log_activity($pdo, 'Reservation Fulfilled', 'Checked out ' . $hold['Title'] . ' to Member ID ' . (int)$hold['MemberID'] . ' from hold #' . $holdId . '.');
        add_notification($pdo, [
            'member_id' => (int)$hold['MemberID'],
            'book_id' => (int)$hold['BookID'],
            'type' => 'system',
            'title' => 'Reservation Checked Out',
            'message' => 'Your held copy of ' . $hold['Title'] . ' was checked out. It is due on ' . date('M d, Y', strtotime($dueDate)) . '.',
        ]);
        $success = 'The held copy has been checked out to the member.';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $error instanceof PDOException ? 'Unable to fulfill the hold. Please try again.' : $error->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_borrow'])) {
    try {
        require_valid_csrf_token();
        $requestId = (int)($_POST['request_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        if ($requestId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
            throw new RuntimeException('Select a valid borrow request action.');
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            SELECT bt.TransactionID, bt.MemberID, bt.BookID, b.Title, b.AvailableCopies, m.IsActive
            FROM booktransactions bt
            JOIN books b ON b.BookID = bt.BookID
            JOIN members m ON m.MemberID = bt.MemberID
            WHERE bt.TransactionID = ? AND bt.TransactionType = 'Check Out' AND bt.Status = 'Pending'
            FOR UPDATE
        ");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            throw new RuntimeException('This borrow request has already been processed or does not exist.');
        }

        if ($action === 'approve') {
            if ((int)$request['IsActive'] !== 1) {
                throw new RuntimeException('This member account is inactive.');
            }
            $restrictionMessage = member_borrowing_restriction_message($pdo, (int)$request['MemberID']);
            if ($restrictionMessage !== null) {
                throw new RuntimeException($restrictionMessage);
            }

            $bookLock = $pdo->prepare('SELECT AvailableCopies FROM books WHERE BookID = ? FOR UPDATE');
            $bookLock->execute([(int)$request['BookID']]);
            if ((int)$bookLock->fetchColumn() < 1) {
                throw new RuntimeException('There are no available copies to approve this request.');
            }
            $pdo->prepare("UPDATE books SET AvailableCopies = AvailableCopies - 1 WHERE BookID = ?")->execute([(int)$request['BookID']]);
            $pdo->prepare("UPDATE booktransactions SET Status = 'Active' WHERE TransactionID = ?")->execute([$requestId]);
            $pdo->prepare("UPDATE transactiondetails SET DueDate = DATE_ADD(CURDATE(), INTERVAL 7 DAY), Remarks = 'Borrow request approved by staff' WHERE TransactionID = ?")->execute([$requestId]);
        } else {
            $pdo->prepare("UPDATE booktransactions SET Status = 'Cancelled' WHERE TransactionID = ?")->execute([$requestId]);
            $pdo->prepare("UPDATE transactiondetails SET Remarks = 'Borrow request rejected by staff' WHERE TransactionID = ?")->execute([$requestId]);
        }
        $pdo->commit();
        log_activity($pdo, 'Borrow Request ' . ucfirst($action) . 'd', ucfirst($action) . ' borrow request #' . $requestId . ' for Book ID ' . (int)$request['BookID'] . '.');
        add_notification($pdo, [
            'member_id' => (int)$request['MemberID'],
            'book_id' => (int)$request['BookID'],
            'type' => 'system',
            'title' => $action === 'approve' ? 'Borrow Request Approved' : 'Borrow Request Declined',
            'message' => $action === 'approve'
                ? 'Your request for ' . $request['Title'] . ' was approved. It is due ' . date('M d, Y', strtotime('+7 days')) . '.'
                : 'Your borrow request for ' . $request['Title'] . ' was declined. Please contact the library if you need help.',
        ]);
        $success = $action === 'approve' ? 'Borrow request approved.' : 'Borrow request declined.';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $error instanceof PDOException ? 'Unable to review the borrow request. Please try again.' : $error->getMessage();
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['review_borrow'], $_POST['return_to_librarian_dashboard'])
    && ($_SESSION['role'] ?? '') === 'librarian'
) {
    if ($errors) {
        $_SESSION['flash_error'] = implode(' ', $errors);
    } elseif ($success !== '') {
        $_SESSION['flash_success'] = $success;
    }
    header('Location: librarian_dashboard.php');
    exit;
}

// 1. AUTOMATED OVERDUE CHECK: Flag active loans past due date as Overdue
$pdo->exec("
    UPDATE booktransactions bt
    JOIN transactiondetails td ON bt.TransactionID = td.TransactionID
    SET bt.Status = 'Overdue'
    WHERE bt.Status = 'Active' 
      AND td.DueDate < CURDATE() 
      AND td.ReturnDate IS NULL
            AND NOT EXISTS (
                    SELECT 1 FROM booktransactions renewal
                    WHERE renewal.MemberID = bt.MemberID
                        AND renewal.BookID = bt.BookID
                        AND renewal.TransactionType = 'Renew'
                        AND renewal.Status = 'Pending'
            )
");

$holds = $pdo->query("
    SELECT bt.TransactionID, bt.TransactionDate, b.Title, m.Firstname, m.Lastname, m.Email, td.ExpiryDate
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.TransactionType = 'Reserve' AND bt.Status = 'Active'
    ORDER BY td.ExpiryDate ASC, bt.TransactionDate ASC
")->fetchAll(PDO::FETCH_ASSOC);

$pendingBorrows = $pdo->query("
    SELECT bt.TransactionID, bt.TransactionDate, b.Title, m.Firstname, m.Lastname, m.Email, td.DueDate
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.TransactionType = 'Check Out' AND bt.Status = 'Pending'
    ORDER BY bt.TransactionDate ASC, bt.TransactionID ASC
")->fetchAll(PDO::FETCH_ASSOC);

// 2. FILTER AND PAGE THE TRANSACTION HISTORY
$transactionTypes = ['Check Out', 'Reserve', 'Return', 'Renew', 'Check In', 'Cancel'];
$transactionStatuses = ['Pending', 'Active', 'Overdue', 'Completed', 'Cancelled', 'Expired'];
$transactionSearch = trim($_GET['q'] ?? '');
$transactionTypeFilter = $_GET['type'] ?? '';
$transactionStatusFilter = $_GET['status'] ?? '';
if (!in_array($transactionTypeFilter, $transactionTypes, true)) {
    $transactionTypeFilter = '';
}
if (!in_array($transactionStatusFilter, $transactionStatuses, true)) {
    $transactionStatusFilter = '';
}
$pageSize = (int)($_GET['per_page'] ?? 25);
if (!in_array($pageSize, [25, 50, 100], true)) {
    $pageSize = 25;
}
$transactionPage = max(1, (int)($_GET['page'] ?? 1));

$transactionConditions = [];
$transactionParams = [];
if ($transactionSearch !== '') {
    $transactionConditions[] = "(b.Title LIKE ? OR CONCAT(m.Firstname, ' ', m.Lastname) LIKE ? OR m.Email LIKE ? OR bt.TransactionType LIKE ? OR bt.Status LIKE ?)";
    $searchTerm = '%' . $transactionSearch . '%';
    array_push($transactionParams, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}
if ($transactionTypeFilter !== '') {
    $transactionConditions[] = 'bt.TransactionType = ?';
    $transactionParams[] = $transactionTypeFilter;
}
if ($transactionStatusFilter !== '') {
    $transactionConditions[] = 'bt.Status = ?';
    $transactionParams[] = $transactionStatusFilter;
}
$transactionWhereSql = $transactionConditions ? 'WHERE ' . implode(' AND ', $transactionConditions) : '';
$transactionFromSql = "
    FROM booktransactions bt
    JOIN Books b ON b.BookID = bt.BookID
    JOIN Members m ON m.MemberID = bt.MemberID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
";
$transactionCountStmt = $pdo->prepare("SELECT COUNT(*) $transactionFromSql $transactionWhereSql");
$transactionCountStmt->execute($transactionParams);
$transactionCount = (int)$transactionCountStmt->fetchColumn();
$transactionPageCount = max(1, (int)ceil($transactionCount / $pageSize));
$transactionPage = min($transactionPage, $transactionPageCount);
$transactionOffset = ($transactionPage - 1) * $pageSize;

$transactionStmt = $pdo->prepare("
    SELECT bt.TransactionID, bt.TransactionType, bt.TransactionDate, bt.Status,
           bt.BookID, bt.MemberID, b.Title,
           CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName,
           td.DueDate, td.ReturnDate, td.ExpiryDate, td.Remarks,
           EXISTS (SELECT 1 FROM fines f WHERE f.TransactionID = bt.TransactionID) AS HasFine
    $transactionFromSql
    $transactionWhereSql
    ORDER BY bt.TransactionDate ASC, bt.TransactionID ASC
    LIMIT ? OFFSET ?
");
foreach ($transactionParams as $index => $value) {
    $transactionStmt->bindValue($index + 1, $value, PDO::PARAM_STR);
}
$transactionStmt->bindValue(count($transactionParams) + 1, $pageSize, PDO::PARAM_INT);
$transactionStmt->bindValue(count($transactionParams) + 2, $transactionOffset, PDO::PARAM_INT);
$transactionStmt->execute();
$transactions = $transactionStmt->fetchAll(PDO::FETCH_ASSOC);

$transactionUrlParams = [];
if ($transactionSearch !== '') {
    $transactionUrlParams['q'] = $transactionSearch;
}
if ($transactionTypeFilter !== '') {
    $transactionUrlParams['type'] = $transactionTypeFilter;
}
if ($transactionStatusFilter !== '') {
    $transactionUrlParams['status'] = $transactionStatusFilter;
}
$transactionUrlParams['per_page'] = $pageSize;

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Librarian Dashboard</span>
        <h1>Library Transactions</h1>
        <p>Track every book transaction, request, due date, return date, and remarks.</p>
    </div>
</section>

<section class="admin-page">
    <div class="container admin-grid">
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Librarian Menu</span>
            </div>
            <nav class="admin-menu">
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'librarian_dashboard.php' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="books.php"><i class="fa-solid fa-book-open"></i> View Catalog</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a class="active" href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head"><div><span class="section-tag">Borrow Requests</span><h2>Pending Approvals</h2></div></div>
                <div class="admin-book-list">
                    <?php if (empty($pendingBorrows)): ?>
                        <div class="empty-msg">There are no pending borrow requests.</div>
                    <?php else: foreach ($pendingBorrows as $request): ?>
                        <div class="admin-book-row">
                            <div class="admin-book-info">
                                <span class="admin-book-title"><?= htmlspecialchars($request['Title']) ?></span>
                                <span class="admin-book-meta"><?= htmlspecialchars($request['Firstname'] . ' ' . $request['Lastname']) ?> · <?= htmlspecialchars($request['Email']) ?></span>
                                <span class="admin-book-meta">Requested <?= date('M d, Y H:i', strtotime($request['TransactionDate'])) ?> · Due date if approved: <?= !empty($request['DueDate']) ? date('M d, Y', strtotime($request['DueDate'])) : date('M d, Y', strtotime('+7 days')) ?></span>
                            </div>
                            <form method="POST" style="display: inline-flex; gap: 8px;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="request_id" value="<?= (int)$request['TransactionID'] ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-sm btn-primary">Approve</button>
                                <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline" onclick="return confirm('Decline this borrow request?');">Decline</button>
                                <input type="hidden" name="review_borrow" value="1">
                            </form>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head"><div><span class="section-tag">Reservation Queue</span><h2>Reserved Books Ready for Checkout</h2></div></div>
                <div class="admin-book-list">
                    <?php if (empty($holds)): ?>
                        <div class="empty-msg">There are no reserved books ready for checkout.</div>
                    <?php else: foreach ($holds as $hold): ?>
                        <div class="admin-book-row">
                            <div class="admin-book-info">
                                <span class="admin-book-title"><?= htmlspecialchars($hold['Title']) ?></span>
                                <span class="admin-book-meta"><?= htmlspecialchars($hold['Firstname'] . ' ' . $hold['Lastname']) ?> · <?= htmlspecialchars($hold['Email']) ?></span>
                                <span class="admin-book-meta">Pickup deadline: <?= !empty($hold['ExpiryDate']) ? date('M d, Y', strtotime($hold['ExpiryDate'])) : 'Not set' ?></span>
                            </div>
                            <form method="POST" onsubmit="return confirm('Confirm pickup and check out this held copy?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="hold_id" value="<?= (int)$hold['TransactionID'] ?>">
                                <button class="btn btn-primary btn-small" type="submit" name="fulfill_hold" value="1">Check Out Reserved Book</button>
                            </form>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <section class="admin-panel admin-list-panel" id="allTransactions">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Circulation</span>
                        <h2>All Transactions (<?= $transactionCount ?>)</h2>
                    </div>
                </div>

                <form class="report-filter no-print" method="GET" action="transactions.php">
                    <label>
                        Search
                        <input type="search" name="q" value="<?= htmlspecialchars($transactionSearch) ?>" placeholder="Book, member, email, type, or status">
                    </label>
                    <label>
                        Type
                        <select name="type">
                            <option value="">All types</option>
                            <?php foreach ($transactionTypes as $typeOption): ?>
                                <option value="<?= htmlspecialchars($typeOption) ?>" <?= $transactionTypeFilter === $typeOption ? 'selected' : '' ?>><?= htmlspecialchars($typeOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Status
                        <select name="status">
                            <option value="">All statuses</option>
                            <?php foreach ($transactionStatuses as $statusOption): ?>
                                <option value="<?= htmlspecialchars($statusOption) ?>" <?= $transactionStatusFilter === $statusOption ? 'selected' : '' ?>><?= htmlspecialchars($statusOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Per page
                        <select name="per_page">
                            <?php foreach ([25, 50, 100] as $pageSizeOption): ?>
                                <option value="<?= $pageSizeOption ?>" <?= $pageSize === $pageSizeOption ? 'selected' : '' ?>><?= $pageSizeOption ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-filter"></i> Apply</button>
                    <a class="btn btn-outline btn-sm" href="transactions.php#allTransactions">Clear</a>
                </form>
                <p class="admin-book-meta">
                    Showing <?= $transactionCount === 0 ? 0 : $transactionOffset + 1 ?>–<?= min($transactionOffset + $pageSize, $transactionCount) ?> of <?= $transactionCount ?> transactions, oldest first.
                </p>

                <div class="admin-book-list">
                    <?php if (empty($transactions)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <h3>No transactions match</h3>
                            <p>Try changing or clearing the search and filters.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Member</th>
                                        <th>Book</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                        <th>Return Date</th>
                                        <th>Expiry Date</th>
                                        <th>Remarks</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $rowNumber = $transactionOffset + 1; ?>
                                    <?php foreach ($transactions as $txn): ?>
                                        <?php 
                                            $statusLower = strtolower(trim($txn['Status']));
                                            $dueDateStr = !empty($txn['DueDate']) ? strtotime($txn['DueDate']) : null;
                                            $returnDateStr = !empty($txn['ReturnDate']) ? strtotime($txn['ReturnDate']) : null;
                                            $isPastDue = ($dueDateStr && $dueDateStr < strtotime('today') && empty($txn['ReturnDate']));

                                            // Determine display text and CSS status badge class
                                            if ($statusLower === 'overdue' || ($statusLower === 'active' && $isPastDue)) {
                                                $statusClass = 'status-danger';
                                                $statusDisplay = 'Overdue';
                                            } elseif ($statusLower === 'active') {
                                                $statusClass = 'status-active';
                                                $statusDisplay = 'Active';
                                            } elseif ($statusLower === 'completed') {
                                                $statusClass = 'status-success';
                                                $statusDisplay = 'Completed';
                                            } elseif (in_array($statusLower, ['cancelled', 'expired'], true)) {
                                                $statusClass = 'status-danger';
                                                $statusDisplay = ucfirst($statusLower);
                                            } else {
                                                $statusClass = 'status-pending';
                                                $statusDisplay = !empty($txn['Status']) ? $txn['Status'] : 'Pending';
                                            }

                                            // DYNAMIC REMARKS LOGIC: Update remarks based on return state
                                            $remarksDisplay = $txn['Remarks'] ?? '';

                                            if (!empty($txn['ReturnDate'])) {
                                                // Check if it was returned late or on time
                                                if ($dueDateStr && $returnDateStr > $dueDateStr) {
                                                    $remarksDisplay = 'Returned Late (Overdue)';
                                                } else {
                                                    $remarksDisplay = 'Returned On Time';
                                                }
                                            } elseif ($statusLower === 'overdue' || $isPastDue) {
                                                $remarksDisplay = 'Item Overdue - Pending Return';
                                            } elseif (empty($remarksDisplay)) {
                                                $remarksDisplay = 'No remarks';
                                            }

                                            $typeDisplay = !empty(trim($txn['TransactionType'])) ? $txn['TransactionType'] : 'Check Out';
                                        ?>
                                        <tr>
                                            <td><?= $rowNumber++ ?></td>
                                            <td><?= htmlspecialchars($txn['MemberName'] ?? 'Member') ?></td>
                                            <td><?= htmlspecialchars($txn['Title'] ?? 'Book') ?></td>
                                            <td><?= htmlspecialchars($typeDisplay) ?></td>
                                            <td><?= htmlspecialchars(date('M d, Y', strtotime($txn['TransactionDate']))) ?></td>
                                            <td>
                                                <span class="status <?= $statusClass ?>">
                                                    <?= htmlspecialchars($statusDisplay) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="<?= $isPastDue ? 'color: #dc3545; font-weight: bold;' : '' ?>">
                                                    <?= htmlspecialchars($dueDateStr ? date('M d, Y', $dueDateStr) : 'N/A') ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($returnDateStr ? date('M d, Y', $returnDateStr) : 'N/A') ?></td>
                                            <td><?= htmlspecialchars(!empty($txn['ExpiryDate']) ? date('M d, Y', strtotime($txn['ExpiryDate'])) : 'N/A') ?></td>
                                            <td><?= htmlspecialchars($remarksDisplay) ?></td>
                                            <td>
                                                <?php if (in_array($txn['Status'], ['Pending', 'Cancelled', 'Expired', 'Completed'], true) && empty($txn['HasFine'])): ?>
                                                    <form method="POST" onsubmit="return confirm('Delete this transaction permanently?');">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                        <input type="hidden" name="transaction_id" value="<?= (int)$txn['TransactionID'] ?>">
                                                        <button type="submit" name="delete_transaction" value="1" class="btn btn-sm btn-danger" aria-label="Delete transaction <?= (int)$txn['TransactionID'] ?>">
                                                            <i class="fa-solid fa-trash" aria-hidden="true"></i> Delete
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="admin-book-meta">Protected</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($transactionPageCount > 1): ?>
                            <nav class="report-pagination" aria-label="Transaction pages">
                                <?php if ($transactionPage > 1): ?>
                                    <?php $previousParams = $transactionUrlParams; $previousParams['page'] = $transactionPage - 1; ?>
                                    <a class="btn btn-outline btn-sm" href="?<?= htmlspecialchars(http_build_query($previousParams)) ?>">Previous</a>
                                <?php endif; ?>
                                <span>Page <?= $transactionPage ?> of <?= $transactionPageCount ?></span>
                                <?php if ($transactionPage < $transactionPageCount): ?>
                                    <?php $nextParams = $transactionUrlParams; $nextParams['page'] = $transactionPage + 1; ?>
                                    <a class="btn btn-outline btn-sm" href="?<?= htmlspecialchars(http_build_query($nextParams)) ?>">Next</a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>