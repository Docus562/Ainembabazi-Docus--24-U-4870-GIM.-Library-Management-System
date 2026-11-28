<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['role'] ?? '') === 'librarian') {
    header('Location: librarian_dashboard.php');
    exit;
}

require_once 'includes/header.php';

$bookCount = (int)$pdo->query("SELECT COUNT(*) FROM Books")->fetchColumn();
$memberCount = (int)$pdo->query("SELECT COUNT(*) FROM Members")->fetchColumn();
$activeBorrowCount = (int)$pdo->query("SELECT COUNT(*) FROM booktransactions WHERE Status = 'Active'")->fetchColumn();
$recentBooks = $pdo->query("SELECT b.BookID, b.Title, b.ISBN, b.AvailableCopies, a.AuthorName, c.CategoryName
    FROM Books b
    LEFT JOIN Authors a ON b.AuthorID = a.AuthorID
    LEFT JOIN Categories c ON b.CategoryID = c.CategoryID
    ORDER BY b.BookID DESC
    LIMIT 6")->fetchAll();

// The admin dashboard opens the inbox view, so messages are marked
// as read when the dashboard is loaded from the staff role.
$markRead = $pdo->prepare("UPDATE ContactMessages SET Status = 'read' WHERE Status = 'new'");
$markRead->execute();
$markedReadCount = $markRead->rowCount();
if ($markedReadCount > 0) {
    log_activity($pdo, 'Inbox Viewed', $markedReadCount . ' new contact message(s) marked as read.');
}

$newMessageCount = (int)$pdo->query("SELECT COUNT(*) FROM ContactMessages WHERE Status = 'new'")->fetchColumn();
$notificationCount = count_unread_notifications($pdo, null, (int)($_SESSION['user_id'] ?? 0));
$recentMessages = $pdo->query("SELECT MessageID, Name, Email, Subject, Message, Status, SentAt
    FROM ContactMessages
    ORDER BY SentAt DESC
    LIMIT 6")->fetchAll();
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Admin Dashboard</span>
        <h1>Welcome, <?= htmlspecialchars($_SESSION['firstname'] ?? 'Admin') ?></h1>
        <p>Monitor the library, manage books, and review activity.</p>
    </div>
</section>

<section class="admin-page">
    <div class="container admin-grid">
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Admin Menu</span>
            </div>
            <nav class="admin-menu">
                <a class="active" href="admin_dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="admin.php"><i class="fa-solid fa-book"></i> Books</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="manage_users.php"><i class="fa-solid fa-user-gear"></i> Staff Users</a>
                <?php endif; ?>
                <a href="categories.php"><i class="fa-solid fa-list"></i> Categories</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content reveal">
            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Overview</span>
                        <h2>Library Dashboard</h2>
                    </div>
                    <div class="admin-dashboard-actions">
                        <a href="admin.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Book</a>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                            <a href="manage_users.php" class="btn btn-outline"><i class="fa-solid fa-user-plus"></i> Manage Users</a>
                        <?php endif; ?>
                        <a href="#contactMessages" class="btn btn-outline notification-badge">
                            <i class="fa-solid fa-envelope"></i>
                            <span class="notification-count"><?= $newMessageCount ?></span>
                            <span class="notification-label">New messages</span>
                        </a>
                        <a href="notifications.php" class="btn btn-outline notification-badge">
                            <i class="fa-solid fa-bell"></i>
                            <?php if ($notificationCount > 0): ?><span class="notification-count"><?= (int)$notificationCount ?></span><?php endif; ?>
                            <span class="notification-label">Alerts</span>
                        </a>
                    </div>
                </div>

                <?php if ($newMessageCount > 0): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-envelope-circle-check"></i>
                        You have <?= $newMessageCount ?> new contact message<?= $newMessageCount > 1 ? 's' : '' ?>.
                    </div>
                <?php endif; ?>

                <div class="dashboard-stats-grid">
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-book-open-reader"></i></span>
                        <div>
                            <span class="stat-label">Total Books</span>
                            <span class="stat-value"><?= $bookCount ?></span>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-users"></i></span>
                        <div>
                            <span class="stat-label">Members</span>
                            <span class="stat-value"><?= $memberCount ?></span>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-arrows-rotate"></i></span>
                        <div>
                            <span class="stat-label">Active Transactions</span>
                            <span class="stat-value"><?= $activeBorrowCount ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Catalog</span>
                        <h2>Recently Added Books</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php foreach ($recentBooks as $book): ?>
                        <div class="admin-book-row">
                            <div class="admin-book-info">
                                <span class="admin-book-title"><?= htmlspecialchars($book['Title']) ?></span>
                                <span class="admin-book-meta"><?= htmlspecialchars($book['AuthorName'] ?? 'Unknown Author') ?> • <?= htmlspecialchars($book['CategoryName'] ?? 'Uncategorized') ?></span>
                            </div>
                            <div class="admin-book-isbn"><?= htmlspecialchars($book['ISBN']) ?></div>
                            <div class="admin-copy-count"><?= (int)$book['AvailableCopies'] ?> copies</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section id="contactMessages" class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Inbox</span>
                        <h2>Recent Contact Messages</h2>
                    </div>
                    <?php if ($newMessageCount > 0): ?>
                        <span class="badge badge-danger"><?= $newMessageCount ?> new</span>
                    <?php endif; ?>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($recentMessages)): ?>
                        <div class="empty-msg">No contact messages yet.</div>
                    <?php else: ?>
                        <?php foreach ($recentMessages as $message): ?>
                            <div class="admin-book-row">
                                <div class="admin-book-info">
                                    <span class="admin-book-title"><?= htmlspecialchars($message['Name']) ?></span>
                                    <span class="admin-book-meta"><?= htmlspecialchars($message['Subject']) ?> • <?= htmlspecialchars($message['Email']) ?></span>
                                    <span class="admin-book-meta"><?= htmlspecialchars($message['Message']) ?></span>
                                </div>
                                <div class="admin-book-isbn"><?= htmlspecialchars($message['Status']) ?></div>
                                <div class="admin-copy-count">
                                    <?= htmlspecialchars(date('M d, Y', strtotime($message['SentAt']))) ?>
                                    <br>
                                    <a href="admin_reply_contact.php?id=<?= (int)$message['MessageID'] ?>" class="btn btn-ghost-dark btn-small">Reply</a>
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
