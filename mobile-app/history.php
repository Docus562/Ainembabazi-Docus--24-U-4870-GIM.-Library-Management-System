<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. AUTHENTICATION GUARD
$memberId = require_active_member($pdo);

// 2. FETCH ALL HISTORICAL & ACTIVE TRANSACTIONS FOR MEMBER
$stmt = $pdo->prepare("
    SELECT 
        bt.TransactionID,
        bt.BookID,
        bt.TransactionType,
        bt.Status AS TransactionStatus,
        bt.TransactionDate,
        b.Title AS BookTitle,
        c.CategoryName,
        td.DueDate,
        td.ReturnDate
    FROM booktransactions bt
    JOIN Books b ON b.BookID = bt.BookID
    LEFT JOIN Categories c ON c.CategoryID = b.CategoryID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.MemberID = ?
            AND (bt.TransactionType <> 'Return' OR bt.Status = 'Completed')
    ORDER BY bt.TransactionDate DESC, bt.TransactionID DESC
");
$stmt->execute([$memberId]);
$historyList = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<section class="dashboard-hero">
    <div class="container dashboard-hero-content reveal">
        <div>
            <span class="section-tag light-tag">Reading Records</span>
            <h1>Borrowing & Activity History</h1>
            <p>Track all your past checked-out books, renewal requests, and return records.</p>
        </div>
        <div class="dashboard-hero-actions">
            <a href="dashboard.php" class="btn btn-ghost"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="books.php" class="btn btn-primary"><i class="fa-solid fa-book-open"></i> Browse Books</a>
        </div>
    </div>
</section>

<section class="dashboard-main" style="padding: 40px 0;">
    <div class="container dashboard-grid">
        <!-- SIDEBAR NAVIGATION -->
        <aside class="dashboard-sidebar reveal">
            <div class="profile-card">
                <div class="profile-avatar"><i class="fa-solid fa-user"></i></div>
                <div class="profile-info">
                    <h3><?= htmlspecialchars($_SESSION['firstname'] ?? 'Library') ?> <?= htmlspecialchars($_SESSION['lastname'] ?? 'Member') ?></h3>
                    <span><?= htmlspecialchars($_SESSION['email'] ?? 'member@libratrack.com') ?></span>
                </div>
            </div>

            <nav class="dashboard-menu">
                <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="books.php"><i class="fa-solid fa-book"></i> Browse Books</a>
                <a class="active" href="history.php"><i class="fa-solid fa-clock-rotate-left"></i> History</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <!-- MAIN HISTORY CONTENT -->
        <main class="dashboard-content reveal">
            <section class="dashboard-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Activity Log</span>
                        <h2>Transaction History</h2>
                    </div>
                </div>

                <div class="table-responsive" style="overflow-x: auto; margin-top: 20px;">
                    <table class="table" style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569; font-size: 14px;">
                                <th style="padding: 14px 12px;">Date</th>
                                <th style="padding: 14px 12px;">Book Title</th>
                                <th style="padding: 14px 12px;">Action Type</th>
                                <th style="padding: 14px 12px;">Return Date</th>
                                <th style="padding: 14px 12px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historyList)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 35px; color: #64748b;">
                                        <i class="fa-solid fa-folder-open" style="font-size: 32px; margin-bottom: 10px; display: block; opacity: 0.5;"></i>
                                        No transaction records found in your borrowing history.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($historyList as $item): ?>
                                    <tr style="border-bottom: 1px solid #f1f5f9; font-size: 14px;">
                                        <!-- DATE -->
                                        <td style="padding: 14px 12px; white-space: nowrap; color: #64748b;">
                                            <?= date('M d, Y', strtotime($item['TransactionDate'])) ?>
                                        </td>

                                        <!-- BOOK DETAILS -->
                                        <td style="padding: 14px 12px;">
                                            <a href="book_details.php?id=<?= (int)$item['BookID'] ?>" style="font-weight: 600; color: #1e293b; text-decoration: none;">
                                                <?= htmlspecialchars($item['BookTitle']) ?>
                                            </a>
                                            <?php if (!empty($item['CategoryName'])): ?>
                                                <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($item['CategoryName']) ?></div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- TRANSACTION TYPE -->
                                        <td style="padding: 14px 12px;">
                                            <span style="font-weight: 500; color: #334155;">
                                                <?= htmlspecialchars($item['TransactionType']) ?>
                                            </span>
                                        </td>

                                        <!-- DUE / RETURN DATE -->
                                        <td style="padding: 14px 12px; color: #475569;">
                                            <?php if (!empty($item['ReturnDate'])): ?>
                                                <span style="color: #166534;"><i class="fa-solid fa-check"></i> Returned: <?= date('M d, Y', strtotime($item['ReturnDate'])) ?></span>
                                            <?php elseif (!empty($item['DueDate'])): ?>
                                                <span><i class="fa-regular fa-calendar"></i> Due: <?= date('M d, Y', strtotime($item['DueDate'])) ?></span>
                                            <?php else: ?>
                                                <span style="color: #94a3b8;">—</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- STATUS BADGE -->
                                        <td style="padding: 14px 12px; white-space: nowrap;">
                                            <?php
                                                $status = strtolower($item['TransactionStatus']);
                                                $badgeStyle = match ($status) {
                                                    'completed' => 'background: #dcfce7; color: #15803d;',
                                                    'active'    => 'background: #dbeafe; color: #1d4ed8;',
                                                    'pending'   => 'background: #fef3c7; color: #b45309;',
                                                    'overdue'   => 'background: #fee2e2; color: #b91c1c;',
                                                    'rejected'  => 'background: #f1f5f9; color: #64748b;',
                                                    default     => 'background: #f1f5f9; color: #475569;'
                                                };
                                            ?>
                                            <span style="padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; <?= $badgeStyle ?>">
                                                <?= ucfirst(htmlspecialchars($item['TransactionStatus'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>