<?php
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth Guard
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['librarian', 'admin'])) {
    $_SESSION['flash_error'] = 'Unauthorized access.';
    header('Location: ../login.php');
    exit;
}

// Process Fine Payment or Waiver
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fine_id'], $_POST['action'])) {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $_SESSION['flash_error'] = $csrfError->getMessage();
        header('Location: manage_fines.php');
        exit;
    }
    $fineId = (int)$_POST['fine_id'];
    $action = $_POST['action'];

    $fineStmt = $pdo->prepare("
        SELECT f.MemberID, f.Amount, f.Status, b.Title
        FROM fines f
        JOIN booktransactions bt ON bt.TransactionID = f.TransactionID
        JOIN books b ON b.BookID = bt.BookID
        WHERE f.FineID = ?
    ");
    $fineStmt->execute([$fineId]);
    $fine = $fineStmt->fetch(PDO::FETCH_ASSOC);

    if (!$fine || $fine['Status'] !== 'Unpaid') {
        $_SESSION['flash_error'] = 'This unpaid fine could not be found.';
    } elseif ($action === 'pay') {
        $stmt = $pdo->prepare("UPDATE fines SET Status = 'Paid', PaidAt = NOW() WHERE FineID = ? AND Status = 'Unpaid'");
        $stmt->execute([$fineId]);
        $_SESSION['flash_success'] = 'Fine payment recorded successfully.';
        log_activity($pdo, 'Fine Paid', sprintf(
            'Fine #%d of Shs %s paid for Member ID %d; book: %s.',
            $fineId,
            number_format((float)$fine['Amount']),
            (int)$fine['MemberID'],
            $fine['Title']
        ));
    } elseif ($action === 'waive') {
        $stmt = $pdo->prepare("UPDATE fines SET Status = 'Waived' WHERE FineID = ? AND Status = 'Unpaid'");
        $stmt->execute([$fineId]);
        $_SESSION['flash_success'] = 'Fine successfully waived.';
        log_activity($pdo, 'Fine Waived', sprintf(
            'Fine #%d of Shs %s waived for Member ID %d; book: %s.',
            $fineId,
            number_format((float)$fine['Amount']),
            (int)$fine['MemberID'],
            $fine['Title']
        ));
    }

    header('Location: manage_fines.php');
    exit;
}

// Fetch Fines
$stmt = $pdo->prepare("
    SELECT 
        f.FineID,
        f.Amount,
        f.Status AS FineStatus,
        f.CreatedAt,
        CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName,
        m.Email,
        b.Title AS BookTitle
    FROM fines f
    JOIN members m ON m.MemberID = f.MemberID
    JOIN booktransactions bt ON bt.TransactionID = f.TransactionID
    JOIN books b ON b.BookID = bt.BookID
    ORDER BY f.Status DESC, f.CreatedAt DESC
");
$stmt->execute();
$fines = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Circulation Control</span>
        <h1>Manage Fines</h1>
        <p>Review outstanding charges, record payments, and waive fines when appropriate.</p>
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
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? '../admin_dashboard.php' : '../librarian_dashboard.php' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="../books.php"><i class="fa-solid fa-book-open"></i> View Catalog</a>
                <a href="../members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="../transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="manage_returns.php"><i class="fa-solid fa-rotate-left"></i> Manage Returns</a>
                <a href="../manage_renewals.php"><i class="fa-solid fa-clock-rotate-left"></i> Manage Renewals</a>
                <a class="active" href="manage_fines.php"><i class="fa-solid fa-file-invoice-dollar"></i> Manage Fines</a>
                <a href="manage_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
                <a href="../reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="../activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
                <?php endif; ?>
                <a href="../logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content reveal">
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="admin-panel" style="background: #fee2e2; border-left: 4px solid #991b1b;">
                    <p style="color: #991b1b; margin: 0; font-weight: 500;">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?>
                    </p>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="admin-panel" style="background: #dcfce7; border-left: 4px solid #166534;">
                    <p style="color: #166534; margin: 0; font-weight: 500;">
                        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?>
                    </p>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Fine Management</span>
                        <h2>Fine &amp; Penalty Records</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($fines)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-file-circle-check"></i>
                            <h3>No fine records</h3>
                            <p>There are no fines to display.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Book Title</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($fines as $fine): ?>
                                        <tr>
                                            <td>
                                                <?= htmlspecialchars($fine['MemberName']) ?><br>
                                                <small style="color: var(--gray);"><?= htmlspecialchars($fine['Email']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($fine['BookTitle']) ?></td>
                                            <td style="font-weight: 700; color: var(--danger);">
                                                Shs <?= number_format((float)$fine['Amount']) ?>
                                            </td>
                                            <td>
                                                <span style="padding: 4px 8px; border-radius: 4px; font-weight: 700; font-size: 12px; <?= $fine['FineStatus'] === 'Paid' ? 'background: #dcfce7; color: #166534;' : ($fine['FineStatus'] === 'Waived' ? 'background: #f1f5f9; color: #475569;' : 'background: #fee2e2; color: #991b1b;') ?>">
                                                    <?= htmlspecialchars($fine['FineStatus']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($fine['FineStatus'] === 'Unpaid'): ?>
                                                    <form method="POST" style="display: inline-flex; gap: 8px;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                        <input type="hidden" name="fine_id" value="<?= (int)$fine['FineID'] ?>">
                                                        <button type="submit" name="action" value="pay" class="btn btn-sm btn-primary">
                                                            Record Payment
                                                        </button>
                                                        <button type="submit" name="action" value="waive" onclick="return confirm('Waive this fine?');" class="btn btn-sm btn-outline">
                                                            Waive
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="color: var(--gray-light); font-size: 13px;">Settled</span>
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