<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. AUTHENTICATION GUARD
$memberId = require_active_member($pdo);

// 2. DASHBOARD COUNTERS
$countStmt =$pdo->prepare("SELECT COUNT(*) FROM booktransactions WHERE MemberID = ? AND TransactionType = 'Check Out' AND Status IN ('Active', 'Overdue')");
$countStmt->execute([$memberId]);
$activeBorrowCount = (int)$countStmt->fetchColumn();

$countStmt =$pdo->prepare("SELECT COUNT(*) FROM booktransactions WHERE MemberID = ? AND TransactionType = 'Check Out' AND Status IN ('Active', 'Overdue', 'Completed')");
$countStmt->execute([$memberId]);
$borrowedHistoryCount = (int)$countStmt->fetchColumn();

$countStmt =$pdo->prepare("SELECT COUNT(*) FROM booktransactions WHERE MemberID = ? AND TransactionType = 'Reserve' AND Status = 'Active'");
$countStmt->execute([$memberId]);
$activeReservationCount = (int)$countStmt->fetchColumn();

$notificationCount = count_unread_notifications($pdo, $memberId, null);
$borrowingRestriction = member_borrowing_restriction_message($pdo, $memberId);

// 3. FETCH BORROWED BOOKS, RENEWAL COUNTS, AND PENDING REQUESTS
$stmt =$pdo->prepare("
    SELECT 
        bt.BookID, 
        bt.TransactionType, 
        bt.Status AS CheckoutStatus,
        b.Title,
        c.CategoryName,
        td.DueDate,
        td.RenewCount,
        f.Amount AS FineAmount,
        f.Status AS FineStatus,
        EXISTS (
            SELECT 1 FROM reviews r
            WHERE r.MemberID = bt.MemberID AND r.BookID = bt.BookID
        ) AS HasReview,
        pending_return.TransactionID AS PendingReturnID,
        pending_renew.TransactionID AS PendingRenewID
    FROM booktransactions bt
    JOIN Books b ON b.BookID = bt.BookID
    LEFT JOIN Categories c ON c.CategoryID = b.CategoryID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    LEFT JOIN fines f ON f.TransactionID = bt.TransactionID
    LEFT JOIN booktransactions pending_return
        ON pending_return.MemberID = bt.MemberID
       AND pending_return.BookID = bt.BookID
       AND pending_return.TransactionType = 'Return'
       AND pending_return.Status = 'Pending'
    LEFT JOIN booktransactions pending_renew
        ON pending_renew.MemberID = bt.MemberID
       AND pending_renew.BookID = bt.BookID
       AND pending_renew.TransactionType = 'Renew'
       AND pending_renew.Status = 'Pending'
    WHERE bt.MemberID = ?
      AND bt.TransactionType = 'Check Out'
      AND bt.Status IN ('Active', 'Overdue')
    ORDER BY bt.TransactionDate DESC
");
$stmt->execute([$memberId]);
$borrowedBooks =$stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<section class="dashboard-hero">
    <div class="container dashboard-hero-content reveal">
        <div>
            <span class="section-tag light-tag">Member Dashboard</span>
            <h1>Welcome back, <?= htmlspecialchars($_SESSION['firstname'] ?? 'Reader') ?>!</h1>
            <p>Manage your library membership and keep track of your reading journey.</p>
        </div>
        <div class="dashboard-hero-actions">
            <a href="books.php" class="btn btn-ghost"><i class="fa-solid fa-book-open"></i> Browse Books</a>
            <a href="notifications.php" class="btn btn-outline">
                <i class="fa-solid fa-bell"></i>
                Notifications
                <?php if ($notificationCount > 0): ?>
                    <span class="notification-count" style="margin-left: 8px; min-width: 20px;"><?= (int)$notificationCount ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="btn btn-primary"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>
</section>

<!-- FLASH MESSAGES -->
<div class="container" style="margin-top: 20px;">
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger" style="padding: 12px 20px; background: #fee2e2; color: #991b1b; border-radius: 6px; margin-bottom: 15px;">
            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success" style="padding: 12px 20px; background: #dcfce7; color: #166534; border-radius: 6px; margin-bottom: 15px;">
            <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if ($borrowingRestriction !== null): ?>
        <div class="alert alert-error" style="margin-bottom: 15px;">
            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($borrowingRestriction) ?>
        </div>
    <?php endif; ?>
</div>

<section class="dashboard-stats">
    <div class="container dashboard-stats-grid">
        <div class="dashboard-stat-card reveal">
            <div class="dashboard-stat-icon"><i class="fa-solid fa-book"></i></div>
            <div>
                <span class="dash-stat-label">Books Borrowed</span>
                <span class="dash-stat-number"><?= $activeBorrowCount ?></span>
            </div>
        </div>
        <div class="dashboard-stat-card reveal">
            <div class="dashboard-stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
            <div>
                <span class="dash-stat-label">Borrowed History</span>
                <span class="dash-stat-number"><?= $borrowedHistoryCount ?></span>
            </div>
        </div>
        <div class="dashboard-stat-card reveal">
            <div class="dashboard-stat-icon"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <span class="dash-stat-label">Active Reservations</span>
                <span class="dash-stat-number"><?= $activeReservationCount ?></span>
            </div>
        </div>
    </div>
</section>

<section class="dashboard-main">
    <div class="container dashboard-grid">
        <aside class="dashboard-sidebar reveal">
            <div class="profile-card">
                <div class="profile-avatar"><i class="fa-solid fa-user"></i></div>
                <div class="profile-info">
                    <h3><?= htmlspecialchars($_SESSION['firstname'] ?? 'Library') ?> <?= htmlspecialchars($_SESSION['lastname'] ?? 'Member') ?></h3>
                    <span><?= htmlspecialchars($_SESSION['email'] ?? 'member@libratrack.com') ?></span>
                </div>
                <a href="profile.php" class="btn btn-outline btn-block"><i class="fa-solid fa-user-pen"></i> Edit Profile</a>
            </div>

            <nav class="dashboard-menu">
                <a class="active" href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="books.php"><i class="fa-solid fa-book"></i> Browse Books</a>
                <a href="my_requests.php"><i class="fa-solid fa-list-check"></i> My Requests</a>
                <a href="history.php"><i class="fa-solid fa-clock-rotate-left"></i> History</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="dashboard-content reveal">
            <section class="dashboard-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Overview</span>
                        <h2>My Reading Dashboard</h2>
                    </div>
                    <a href="books.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Borrow a Book</a>
                </div>

                <div class="dashboard-book-list">
                    <?php if (empty($borrowedBooks)): ?>
                        <div class="empty-state reveal">
                            <i class="fa-solid fa-book-open-reader"></i>
                            <h3>No active borrowed books</h3>
                            <p>You do not have any books currently checked out.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($borrowedBooks as$book): ?>
                            <?php 
                                $isReturnPending = !empty($book['PendingReturnID']);
                                $isRenewPending = !empty($book['PendingRenewID']);
                                $hasReviewed = (bool)$book['HasReview'];
                                
                                if ($isReturnPending) {
                                    $displayStatus = 'Return Pending';$statusBadgeClass = 'status-pending';
                                } elseif ($isRenewPending) {
                                    $displayStatus = 'Renewal Pending';$statusBadgeClass = 'status-pending';
                                } elseif (strtolower($book['CheckoutStatus']) === 'overdue' || (!empty($book['DueDate']) && strtotime($book['DueDate']) < strtotime(date('Y-m-d')))) {
                                    $displayStatus = 'Overdue';$statusBadgeClass = 'status-danger';
                                } else {
                                    $displayStatus = 'Borrowed';$statusBadgeClass = 'status-active';
                                }
                            ?>
                            <div class="dashboard-book-row">
                                <a href="book_details.php?id=<?= (int)$book['BookID'] ?>" class="dashboard-book-row-link">
                                    <div class="book-thumb">
                                        <span><?= htmlspecialchars(strtoupper(substr($book['Title'], 0, 1))) ?></span>
                                    </div>
                                    <div class="book-details">
                                        <span class="book-category"><?= htmlspecialchars($book['CategoryName'] ?? 'Uncategorized') ?></span>
                                        <h3><?= htmlspecialchars($book['Title']) ?></h3>
                                        <p>
                                            <i class="fa-solid fa-calendar-days"></i>
                                            Due: <?= htmlspecialchars(!empty($book['DueDate']) ? date('M d, Y', strtotime($book['DueDate'])) : 'N/A') ?>
                                        </p>
                                        <?php if (!empty($book['FineStatus'])): ?>
                                            <p style="color: <?= $book['FineStatus'] === 'Unpaid' ? '#b91c1c' : '#166534' ?>;">
                                                <i class="fa-solid fa-file-invoice-dollar"></i>
                                                Fine: Shs <?= number_format((float)$book['FineAmount']) ?> (<?= htmlspecialchars($book['FineStatus']) ?>)
                                                <?php if ($book['FineStatus'] === 'Unpaid'): ?>
                                                    · Pay the librarian; return approval waits for payment.
                                                <?php endif; ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="book-action">
                                        <span class="status <?= $statusBadgeClass ?>">
                                            <?= htmlspecialchars($displayStatus) ?>
                                        </span>
                                    </div>
                                </a>

                                <div class="book-action-inline" style="display: flex; gap: 8px; align-items: center;">
                                    <?php if (!$hasReviewed): ?>
                                        <a href="book_details.php?id=<?= (int)$book['BookID'] ?>#review-form" class="btn btn-sm btn-outline">
                                            <i class="fa-solid fa-star"></i> Review Book
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($isReturnPending): ?>
                                        <!-- STATE 1: RETURN PENDING -->
                                        <button type="button" class="btn btn-sm btn-disabled" disabled aria-disabled="true" style="opacity:0.65; cursor:not-allowed; pointer-events:none; background-color:#f1f5f9; color:#64748b; border:1px solid #cbd5e1;">
                                            <i class="fa-solid fa-hourglass-half"></i> Return Requested
                                        </button>
                                    <?php elseif ($isRenewPending): ?>
                                        <!-- STATE 2: RENEWAL PENDING -->
                                        <button type="button" class="btn btn-sm btn-disabled" disabled style="opacity:0.65; cursor:not-allowed; pointer-events:none; background-color:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">
                                            <i class="fa-solid fa-arrows-rotate fa-spin"></i> Renewal Requested
                                        </button>
                                    <?php else: ?>
                                        <!-- STATE 3: ACTIVE ACTIONS AVAILABLE -->
                                        <?php 
                                            $maxRenewals = 1;
                                            $isOverdue = strtolower($book['CheckoutStatus']) === 'overdue' || (!empty($book['DueDate']) && strtotime($book['DueDate']) < strtotime(date('Y-m-d')));
                                            $renewCount = (int)($book['RenewCount'] ?? 0);
                                            $canRenew = !$isOverdue && ($renewCount <$maxRenewals);
                                        ?>

                                        <?php if ($canRenew): ?>
                                            <form method="POST" action="renew.php" onsubmit="return confirm('Request a 7-day loan extension from librarian?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                <input type="hidden" name="book_id" value="<?= (int)$book['BookID'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline renew-book-btn" style="border-color: #3b82f6; color: #2563eb;">
                                                    <i class="fa-solid fa-arrows-rotate"></i> Renew (<?= $renewCount ?>/<?= $maxRenewals ?>)
                                                </button>
                                            </form>
                                        <?php elseif ($isOverdue && $renewCount < $maxRenewals): ?>
                                            <button type="button" class="btn btn-sm btn-disabled" disabled 
                                                    title="Overdue books cannot be renewed" 
                                                    style="opacity:0.5; cursor:not-allowed; background:#f8fafc; border:1px solid #e2e8f0; color:#94a3b8;">
                                                <i class="fa-solid fa-ban"></i> Overdue
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($hasReviewed): ?>
                                            <form method="POST" action="return.php" onsubmit="return confirm('Are you sure you want to request a return for &quot;<?= htmlspecialchars($book['Title'], ENT_QUOTES) ?>&quot;?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                <input type="hidden" name="book_id" value="<?= (int)$book['BookID'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline return-book-btn"><i class="fa-solid fa-rotate-left"></i> Return</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-disabled" disabled title="Submit a review before returning this book" style="opacity:0.65; cursor:not-allowed;">
                                                <i class="fa-solid fa-lock"></i> Review Required
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const returnButtons = document.querySelectorAll('.return-book-btn');
    returnButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            if (this.dataset.submitting === 'true') {
                e.preventDefault();
                alert('Your return request has already been submitted. Please wait for librarian approval.');
                return;
            }

            const bookTitle = this.getAttribute('data-title') || 'this book';
            if (!confirm(`Are you sure you want to request a return for "${bookTitle}"?`)) {
                e.preventDefault();
            } else {
                this.dataset.submitting = 'true';
                this.setAttribute('aria-disabled', 'true');
                this.style.opacity = '0.5';
                this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';
            }
        });
    });

});
</script>

<?php require_once 'includes/footer.php'; ?>