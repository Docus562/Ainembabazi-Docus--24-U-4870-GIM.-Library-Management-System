<?php
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. AUTHENTICATION & ROLE GUARD
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    $_SESSION['flash_error'] = 'Unauthorized access.';
    header('Location: ../login.php');
    exit;
}

// 2. POST HANDLER: APPROVE OR REJECT RETURN REQUEST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action'])) {
    $pendingId = (int)$_POST['request_id'];
    $action = $_POST['action'];

    if ($pendingId <= 0) {
        $_SESSION['flash_error'] = 'Invalid request identifier.';
        header('Location: manage_returns.php');
        exit;
    }

    try {
        require_valid_csrf_token();
        $pdo->beginTransaction();

        // Lock & fetch details of the pending Return transaction
        $stmt = $pdo->prepare("
            SELECT bt.TransactionID, bt.MemberID, bt.BookID
            FROM booktransactions bt
            LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
            WHERE bt.TransactionID = ?
              AND bt.Status = 'Pending'
              AND (
                  bt.TransactionType = 'Return'
                  OR (NULLIF(TRIM(bt.TransactionType), '') IS NULL AND td.Remarks LIKE 'Return request awaiting librarian approval%')
              )
            FOR UPDATE
        ");
        $stmt->execute([$pendingId]);
        $pendingTx = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pendingTx) {
            throw new Exception('Pending return request not found or already processed.');
        }

        $memberId = (int)$pendingTx['MemberID'];
        $bookId = (int)$pendingTx['BookID'];

        if ($action === 'approve') {
            $fineAmount = null;
            $checkoutStmt = $pdo->prepare("
                SELECT bt.TransactionID, td.DueDate,
                       GREATEST(DATEDIFF(CURDATE(), td.DueDate), 0) AS DaysOverdue
                FROM booktransactions bt
                LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
                WHERE bt.MemberID = ? AND bt.BookID = ?
                  AND bt.TransactionType = 'Check Out'
                  AND bt.Status IN ('Active', 'Overdue')
                ORDER BY bt.TransactionID DESC
                LIMIT 1
                FOR UPDATE
            ");
            $checkoutStmt->execute([$memberId, $bookId]);
            $checkoutTx = $checkoutStmt->fetch(PDO::FETCH_ASSOC);

            if (!$checkoutTx) {
                throw new Exception('The active checkout for this return could not be found.');
            }

            $daysOverdue = (int)$checkoutTx['DaysOverdue'];
            if ($daysOverdue > 0) {
                $fineAmount = $daysOverdue * 5000;
                $checkoutId = (int)$checkoutTx['TransactionID'];

                $existingFineStmt = $pdo->prepare("
                    SELECT FineID, Amount, Status
                    FROM fines
                    WHERE TransactionID = ?
                    ORDER BY FineID ASC
                    LIMIT 1
                    FOR UPDATE
                ");
                $existingFineStmt->execute([$checkoutId]);
                $existingFine = $existingFineStmt->fetch(PDO::FETCH_ASSOC);
                $previousFineAmount = $existingFine['Amount'] ?? false;

                $stmt = $pdo->prepare("
                    UPDATE booktransactions
                    SET Status = 'Overdue'
                    WHERE TransactionID = ? AND Status = 'Active'
                ");
                $stmt->execute([$checkoutId]);

                if ($existingFine) {
                    $stmt = $pdo->prepare("
                        UPDATE fines
                        SET Status = IF(Amount < ?, 'Unpaid', Status),
                            PaidAt = IF(Amount < ?, NULL, PaidAt),
                            Amount = ?
                        WHERE FineID = ?
                    ");
                    $stmt->execute([$fineAmount, $fineAmount, $fineAmount, (int)$existingFine['FineID']]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO fines (TransactionID, MemberID, Amount, Status)
                        VALUES (?, ?, ?, 'Unpaid')
                    ");
                    $stmt->execute([$checkoutId, $memberId, $fineAmount]);
                }

                if ($previousFineAmount === false || (float)$previousFineAmount !== (float)$fineAmount) {
                    log_activity($pdo, 'Overdue Fine Assessed', sprintf(
                        'Overdue fine updated to Shs %s at Shs 5,000 per day for Member ID %d on Book ID %d (%d overdue day(s)).',
                        number_format($fineAmount),
                        $memberId,
                        $bookId,
                        $daysOverdue
                    ));
                }

            }

            // A. Complete the selected request and cancel duplicate requests for this loan.
            $stmt = $pdo->prepare("
                UPDATE booktransactions
                SET TransactionType = 'Return', Status = 'Completed'
                WHERE TransactionID = ? AND Status = 'Pending'
            ");
            $stmt->execute([$pendingId]);

            $stmt = $pdo->prepare("
                UPDATE booktransactions bt
                LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
                SET bt.TransactionType = 'Return', bt.Status = 'Cancelled'
                WHERE bt.MemberID = ? AND bt.BookID = ? AND bt.TransactionID <> ? AND bt.Status = 'Pending'
                AND (
                    bt.TransactionType = 'Return'
                    OR (NULLIF(TRIM(bt.TransactionType), '') IS NULL AND td.Remarks LIKE 'Return request awaiting librarian approval%')
                )
            ");
            $stmt->execute([$memberId, $bookId, $pendingId]);

            // B. Mark active/overdue Check Out transaction as Completed
            $stmt = $pdo->prepare("
                UPDATE booktransactions 
                SET Status = 'Completed' 
                WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Check Out' AND Status IN ('Active', 'Overdue')
            ");
            $stmt->execute([$memberId, $bookId]);

            // C. Record Return Date in transactiondetails
            $stmt = $pdo->prepare("
                UPDATE transactiondetails
                SET ReturnDate = CURDATE()
                WHERE TransactionID = ?
            ");
            $stmt->execute([(int)$checkoutTx['TransactionID']]);

            // D. SMART HOLD QUEUE: Check if another member has reserved this book
            $stmt = $pdo->prepare("
                SELECT TransactionID, MemberID 
                FROM booktransactions 
                WHERE BookID = ? AND TransactionType = 'Reserve' AND Status = 'Pending'
                ORDER BY TransactionDate ASC
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->execute([$bookId]);
            $nextHold = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($nextHold) {
                // Activate hold for next waiting member with 3-day pickup window
                $stmt = $pdo->prepare("UPDATE booktransactions SET Status = 'Active' WHERE TransactionID = ?");
                $stmt->execute([$nextHold['TransactionID']]);

                $expiryDate = date('Y-m-d', strtotime('+3 days'));
                $stmt = $pdo->prepare("
                    INSERT INTO transactiondetails (TransactionID, ExpiryDate, Remarks)
                    VALUES (?, ?, 'Book held for pickup until expiration')
                    ON DUPLICATE KEY UPDATE ExpiryDate = VALUES(ExpiryDate), Remarks = VALUES(Remarks)
                ");
                $stmt->execute([$nextHold['TransactionID'], $expiryDate]);

                add_notification($pdo, [
                    'member_id' => (int)$nextHold['MemberID'],
                    'book_id' => $bookId,
                    'type' => 'reservation_ready',
                    'title' => 'Reservation Ready for Pickup',
                    'message' => 'A copy is now held for you. Please collect it by ' . date('M d, Y', strtotime($expiryDate)) . '.',
                    'expires_at' => $expiryDate,
                ]);

                if (function_exists('log_activity')) {
                    log_activity($pdo, 'Hold Activated', "Book ID {$bookId} held for Member ID {$nextHold['MemberID']} until {$expiryDate}.");
                }

                $_SESSION['flash_success'] = 'Return approved. Book placed on HOLD for the next waiting member (3-day pickup window).';
            } else {
                // No holds: Increment stock
                $stmt = $pdo->prepare("UPDATE books SET AvailableCopies = AvailableCopies + 1 WHERE BookID = ?");
                $stmt->execute([$bookId]);

                if (function_exists('log_activity')) {
                    log_activity($pdo, 'Return Approved', "Approved return request #{$pendingId} for Book ID {$bookId}.");
                }

                $_SESSION['flash_success'] = 'Return approved and book inventory updated.';
            }
            if ($fineAmount !== null) {
                $_SESSION['flash_success'] .= sprintf(
                    ' Overdue fine of Shs %s recorded.',
                    number_format($fineAmount)
                );
            }

        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("
                UPDATE booktransactions bt
                LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
                SET bt.TransactionType = 'Return', bt.Status = 'Cancelled'
                WHERE bt.MemberID = ? AND bt.BookID = ? AND bt.Status = 'Pending'
                  AND (
                        bt.TransactionType = 'Return'
                        OR (NULLIF(TRIM(bt.TransactionType), '') IS NULL AND td.Remarks LIKE 'Return request awaiting librarian approval%')
                  )
            ");
            $stmt->execute([$memberId, $bookId]);

            if (function_exists('log_activity')) {
                log_activity($pdo, 'Return Rejected', "Rejected return request #{$pendingId} for Book ID {$bookId}.");
            }

            $_SESSION['flash_success'] = 'Return request rejected.';
        }

        $pdo->commit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: manage_returns.php');
    exit;
}

// 3. FETCH METRICS & PENDING RETURNS
$stmt = $pdo->prepare("
    SELECT 
        bt.TransactionID,
        bt.TransactionDate,
        bt.Status,
        b.BookID,
        b.Title AS BookTitle,
        m.MemberID,
        CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName,
        m.Email,
        COALESCE(request_details.DueDate, checkout_details.DueDate) AS DueDate
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    LEFT JOIN booktransactions checkout 
        ON checkout.MemberID = bt.MemberID 
       AND checkout.BookID = bt.BookID 
       AND checkout.TransactionType = 'Check Out' 
       AND checkout.Status IN ('Active', 'Overdue')
        LEFT JOIN transactiondetails request_details ON request_details.TransactionID = bt.TransactionID
        LEFT JOIN transactiondetails checkout_details ON checkout_details.TransactionID = checkout.TransactionID
    WHERE bt.TransactionType = 'Return'
       OR (
            NULLIF(TRIM(bt.TransactionType), '') IS NULL
            AND request_details.Remarks LIKE 'Return request awaiting librarian approval%'
       )
    ORDER BY bt.TransactionDate DESC, bt.TransactionID DESC
");
$stmt->execute();
$returnRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Collapse repeated transactions for the same member, book, and loan due date.
$returnRequestsByLoan = [];
foreach ($returnRequests as $request) {
    $loanKey = implode(':', [
        (int)$request['MemberID'],
        (int)$request['BookID'],
        $request['DueDate'] ?? '',
    ]);
    $requestPriority = match ($request['Status']) {
        'Pending' => 3,
        'Completed' => 2,
        'Cancelled' => 1,
        default => 0,
    };

    if (!isset($returnRequestsByLoan[$loanKey]) || $requestPriority > $returnRequestsByLoan[$loanKey]['Priority']) {
        $returnRequestsByLoan[$loanKey] = [
            'Priority' => $requestPriority,
            'Request' => $request,
        ];
    }
}

$returnRequests = array_column(array_values($returnRequestsByLoan), 'Request');
$pendingReturnsCount = count(array_filter(
    $returnRequests,
    static fn(array $request): bool => $request['Status'] === 'Pending'
));
$completedReturnsCount = count(array_filter(
    $returnRequests,
    static fn(array $request): bool => $request['Status'] === 'Completed'
));

$outstandingLoansStmt = $pdo->query("
    SELECT
        bt.TransactionID,
        bt.TransactionDate,
        bt.Status,
        b.Title AS BookTitle,
        CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName,
        m.Email,
        td.DueDate,
        CASE
            WHEN td.DueDate < CURDATE() THEN DATEDIFF(CURDATE(), td.DueDate)
            ELSE 0
        END AS DaysOverdue
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.TransactionType = 'Check Out'
      AND bt.Status IN ('Active', 'Overdue')
      AND (td.ReturnDate IS NULL OR td.TransactionID IS NULL)
    ORDER BY DaysOverdue DESC, td.DueDate ASC, bt.TransactionDate ASC
");
$outstandingLoans = $outstandingLoansStmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Circulation Control</span>
        <h1>Manage Return Requests</h1>
        <p>Review all return requests submitted by members and process pending requests.</p>
    </div>
</section>

<section class="admin-page">
    <div class="container admin-grid">
        <!-- SIDEBAR NAVIGATION (MATCHING REPORTS.PHP) -->
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Librarian Menu</span>
            </div>
            <nav class="admin-menu">
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? '../admin_dashboard.php' : '../librarian_dashboard.php' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="../books.php"><i class="fa-solid fa-book-open"></i> View Catalog</a>
                <a href="../members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="../transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                
                <a class="active" href="manage_returns.php"><i class="fa-solid fa-rotate-left"></i> Manage Returns</a>
                <a href="../manage_renewals.php"><i class="fa-solid fa-clock-rotate-left"></i> Manage Renewals</a>
                <a href="manage_fines.php"><i class="fa-solid fa-file-invoice-dollar"></i> Manage Fines</a>
                <a href="manage_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
                
                <a href="../reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="../activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
                <?php endif; ?>
                
                <a href="../logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <!-- MAIN ADMIN CONTENT -->
        <main class="admin-content reveal">
            <!-- FLASH NOTIFICATIONS -->
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="admin-panel" style="background: #fee2e2; border-left: 4px solid #991b1b; margin-bottom: 20px;">
                    <p style="color: #991b1b; margin: 0; font-weight: 500;">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?>
                    </p>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="admin-panel" style="background: #dcfce7; border-left: 4px solid #166534; margin-bottom: 20px;">
                    <p style="color: #166534; margin: 0; font-weight: 500;">
                        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?>
                    </p>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <!-- STATS CARDS OVERVIEW -->
            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Overview</span>
                        <h2>Return Statistics</h2>
                    </div>
                </div>

                <div class="dashboard-stats-grid">
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                        <div>
                            <span class="stat-label">Pending Returns</span>
                            <span class="stat-value"><?= $pendingReturnsCount ?></span>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-book-open"></i></span>
                        <div>
                            <span class="stat-label">Completed Returns</span>
                            <span class="stat-value"><?= $completedReturnsCount ?></span>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-book-open-reader"></i></span>
                        <div>
                            <span class="stat-label">Books Not Returned</span>
                            <span class="stat-value"><?= count($outstandingLoans) ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- RETURN REQUESTS LIST -->
            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Return Requests</span>
                        <h2>All Member Requests</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($returnRequests)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-inbox"></i>
                            <h3>No return requests</h3>
                            <p>Member return requests will appear here.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Member</th>
                                        <th>Requested</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($returnRequests as $req): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($req['BookTitle']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($req['MemberName']) ?><br>
                                                <small style="color: #666;"><?= htmlspecialchars($req['Email']) ?></small>
                                            </td>
                                            <td><?= date('M d, Y H:i', strtotime($req['TransactionDate'])) ?></td>
                                            <td><?= !empty($req['DueDate']) ? date('M d, Y', strtotime($req['DueDate'])) : '—' ?></td>
                                            <td>
                                                <span class="status <?= $req['Status'] === 'Pending' ? 'status-pending' : ($req['Status'] === 'Completed' ? 'status-active' : 'status-danger') ?>">
                                                    <?= htmlspecialchars($req['Status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($req['Status'] === 'Pending'): ?>
                                                    <form method="POST" style="display: inline-flex; gap: 8px;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                        <input type="hidden" name="request_id" value="<?= (int)$req['TransactionID'] ?>">
                                                        <button type="submit" name="action" value="approve" class="btn btn-sm btn-primary">
                                                            Approve
                                                        </button>
                                                        <button type="submit" name="action" value="reject" onclick="return confirm('Reject this return request?');" class="btn btn-sm btn-outline">
                                                            Reject
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="color: #64748b;">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Outstanding Loans</span>
                        <h2>Books Not Yet Returned</h2>
                        <p>Active and overdue checkouts are listed here separately from member return requests.</p>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($outstandingLoans)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-book-circle-check"></i>
                            <h3>No outstanding loans</h3>
                            <p>All checked-out books have been returned.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Member</th>
                                        <th>Borrowed</th>
                                        <th>Due Date</th>
                                        <th>Loan Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($outstandingLoans as $loan): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($loan['BookTitle']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($loan['MemberName']) ?><br>
                                                <small style="color: #666;"><?= htmlspecialchars($loan['Email']) ?></small>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($loan['TransactionDate'])) ?></td>
                                            <td><?= !empty($loan['DueDate']) ? date('M d, Y', strtotime($loan['DueDate'])) : '—' ?></td>
                                            <td>
                                                <?php if ((int)$loan['DaysOverdue'] > 0): ?>
                                                    <span class="status status-danger">
                                                        Overdue by <?= (int)$loan['DaysOverdue'] ?> day(s)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="status status-active">Checked out</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>