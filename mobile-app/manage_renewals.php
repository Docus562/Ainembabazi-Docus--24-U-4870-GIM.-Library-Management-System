<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth Guard
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['librarian', 'admin'], true)) {
    $_SESSION['flash_error'] = 'Unauthorized access.';
    header('Location: login.php');
    exit;
}

// Process Approval / Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action'])) {
    $pendingId = (int)$_POST['request_id'];
    $action = $_POST['action'];

    try {
        require_valid_csrf_token();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT bt.TransactionID, bt.MemberID, bt.BookID, td.DueDate, td.RenewCount 
            FROM booktransactions bt
            LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
            WHERE bt.TransactionID = ? AND bt.TransactionType = 'Renew' AND bt.Status = 'Pending'
            FOR UPDATE
        ");
        $stmt->execute([$pendingId]);
        $renewTx = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$renewTx) {
            throw new Exception('Pending renewal request not found or already processed.');
        }

        $memberId = (int)$renewTx['MemberID'];
        $bookId = (int)$renewTx['BookID'];

        if ($action === 'approve') {
            $overdueBlockMessage = member_overdue_borrowing_block_message($pdo, $memberId);
            if ($overdueBlockMessage !== null) {
                throw new DomainException($overdueBlockMessage);
            }

            $loanStmt = $pdo->prepare("
                SELECT bt.TransactionID, td.RenewCount
                FROM booktransactions bt
                JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
                WHERE bt.MemberID = ? AND bt.BookID = ?
                  AND bt.TransactionType = 'Check Out' AND bt.Status IN ('Active', 'Overdue')
                ORDER BY bt.TransactionID DESC
                LIMIT 1
                FOR UPDATE
            ");
            $loanStmt->execute([$memberId, $bookId]);
            $activeLoan = $loanStmt->fetch(PDO::FETCH_ASSOC);
            if (!$activeLoan) {
                throw new Exception('The active loan for this renewal could not be found.');
            }
            if ((int)$activeLoan['RenewCount'] >= 1) {
                throw new Exception('This loan has already been renewed.');
            }

            // Mark renewal transaction completed
            $stmt = $pdo->prepare("UPDATE booktransactions SET Status = 'Completed' WHERE TransactionID = ?");
            $stmt->execute([$pendingId]);

            // Extend the due date once on the active Check Out record
            $stmt = $pdo->prepare("
                UPDATE transactiondetails
                SET DueDate = DATE_ADD(IFNULL(DueDate, CURDATE()), INTERVAL 7 DAY),
                    RenewCount = RenewCount + 1,
                    Remarks = CONCAT('Renewed on ', NOW(), '. Renewals: ', RenewCount + 1)
                WHERE TransactionID = ?
            ");
            $stmt->execute([(int)$activeLoan['TransactionID']]);
            $pdo->prepare("UPDATE booktransactions SET Status = 'Active' WHERE TransactionID = ? AND Status = 'Overdue'")->execute([(int)$activeLoan['TransactionID']]);

            if (function_exists('log_activity')) {
                log_activity($pdo, 'Renewal Approved', "Approved renewal for Member ID {$memberId} on Book ID {$bookId}.");
            }
            add_notification($pdo, [
                'member_id' => $memberId,
                'book_id' => $bookId,
                'type' => 'system',
                'title' => 'Renewal Approved',
                'message' => 'Your renewal request was approved. Your due date has been extended by 7 days.',
            ]);

            $_SESSION['flash_success'] = 'Renewal approved. Loan due date extended by 7 days.';
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE booktransactions SET Status = 'Cancelled' WHERE TransactionID = ?");
            $stmt->execute([$pendingId]);

            if (function_exists('log_activity')) {
                log_activity($pdo, 'Renewal Rejected', "Rejected renewal request #{$pendingId}.");
            }
            add_notification($pdo, [
                'member_id' => $memberId,
                'book_id' => $bookId,
                'type' => 'system',
                'title' => 'Renewal Not Approved',
                'message' => 'Your renewal request was not approved. Please check your account or contact library staff.',
            ]);

            $_SESSION['flash_success'] = 'Renewal request rejected.';
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: manage_renewals.php');
    exit;
}

// Fetch Pending Renewals
$pendingRenewalsCount = (int)$pdo->query("SELECT COUNT(*) FROM booktransactions WHERE TransactionType = 'Renew' AND Status = 'Pending'")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT bt.TransactionID, bt.TransactionDate, b.Title AS BookTitle,
           CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName, m.Email, td.DueDate
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    LEFT JOIN booktransactions checkout 
        ON checkout.MemberID = bt.MemberID AND checkout.BookID = bt.BookID 
       AND checkout.TransactionType = 'Check Out' AND checkout.Status IN ('Active', 'Overdue')
    LEFT JOIN transactiondetails td ON td.TransactionID = checkout.TransactionID
    WHERE bt.TransactionType = 'Renew' AND bt.Status = 'Pending'
    ORDER BY bt.TransactionDate ASC
");
$stmt->execute();
$pendingRenewals = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Circulation Control</span>
        <h1>Manage Pending Renewals</h1>
        <p>Review and extend borrowing periods for library members.</p>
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
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="manage/manage_returns.php"><i class="fa-solid fa-rotate-left"></i> Manage Returns</a>
                <a class="active" href="manage_renewals.php"><i class="fa-solid fa-clock-rotate-left"></i> Manage Renewals</a>
                <a href="manage/manage_fines.php"><i class="fa-solid fa-file-invoice-dollar"></i> Manage Fines</a>
                <a href="manage/manage_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content reveal">
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div style="padding: 12px 20px; background: #fee2e2; color: #991b1b; border-radius: 6px; margin-bottom: 20px;">
                    <?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div style="padding: 12px 20px; background: #dcfce7; color: #166534; border-radius: 6px; margin-bottom: 20px;">
                    <?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Renewal Queue</span>
                        <h2>Pending Loan Extensions (<?= $pendingRenewalsCount ?>)</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($pendingRenewals)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-inbox"></i>
                            <h3>No pending renewals</h3>
                            <p>All renewal requests have been processed.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingRenewals as $req): ?>
                            <div class="admin-book-row">
                                <div class="admin-book-info">
                                    <span class="admin-book-title"><?= htmlspecialchars($req['BookTitle']) ?></span>
                                    <span class="admin-book-meta"><?= htmlspecialchars($req['MemberName']) ?> • <?= htmlspecialchars($req['Email']) ?></span>
                                    <span class="admin-book-meta">Current Due Date: <?= !empty($req['DueDate']) ? date('M d, Y', strtotime($req['DueDate'])) : 'N/A' ?></span>
                                </div>
                                <div class="admin-copy-count">
                                    <form method="POST" style="display: inline-flex; gap: 8px;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="request_id" value="<?= (int)$req['TransactionID'] ?>">
                                        <button type="submit" name="action" value="approve" class="btn btn-sm btn-primary">Approve</button>
                                        <button type="submit" name="action" value="reject" onclick="return confirm('Reject renewal?');" class="btn btn-sm btn-outline">Reject</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>