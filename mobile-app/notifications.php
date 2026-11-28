<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$memberId = $_SESSION['member_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if ($memberId === null && $userId === null) {
    $_SESSION['flash_error'] = 'Please log in to view your notifications.';
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
        $unreadCount = count_unread_notifications(
            $pdo,
            $memberId !== null ? (int)$memberId : null,
            $userId !== null ? (int)$userId : null
        );
        mark_notifications_read($pdo, $memberId, $userId);
        if ($unreadCount > 0) {
            log_activity($pdo, 'Notifications Marked Read', $unreadCount . ' notification(s) marked as read.');
        }
        $_SESSION['flash_success'] = 'Notifications marked as read.';
    } catch (Throwable $error) {
        $_SESSION['flash_error'] = $error->getMessage();
    }
    header('Location: notifications.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT n.*,
           b.Title AS BookTitle,
           CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName,
           CONCAT(u.Firstname, ' ', u.Lastname) AS StaffName
    FROM notifications n
    LEFT JOIN books b ON b.BookID = n.RelatedBookID
    LEFT JOIN members m ON m.MemberID = n.MemberID
    LEFT JOIN users u ON u.UserID = n.UserID
    WHERE (
        (? IS NOT NULL AND n.MemberID = ?)
        OR (? IS NOT NULL AND n.UserID = ?)
        OR (n.MemberID IS NULL AND n.UserID IS NULL)
    )
    ORDER BY n.CreatedAt DESC
");

$stmt->execute([
    $memberId,
    $memberId,
    $userId,
    $userId,
]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Notifications</span>
        <h1>Library Alerts</h1>
        <p>Keep up with due-date reminders, overdue notices, and staff updates.</p>
    </div>
</section>

<section class="admin-page">
    <div class="container admin-grid">
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title">
                <i class="fa-solid fa-bell"></i>
                <span>Quick Menu</span>
            </div>
            <nav class="admin-menu">
                <?php if (isset($_SESSION['member_id'])): ?>
                    <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                    <a href="books.php"><i class="fa-solid fa-book"></i> Browse Books</a>
                    <a href="history.php"><i class="fa-solid fa-clock-rotate-left"></i> History</a>
                <?php else: ?>
                    <a href="admin_dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                    <a href="manage/manage_fines.php"><i class="fa-solid fa-file-invoice-dollar"></i> Fines</a>
                    <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <?php endif; ?>
                <a class="active" href="notifications.php"><i class="fa-solid fa-bell"></i> Notifications</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content reveal">
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 20px;">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="alert alert-success" style="margin-bottom: 20px;">
                    <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Inbox</span>
                        <h2>Recent Notifications</h2>
                    </div>
                    <?php if (!empty($notifications)): ?>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <button type="submit" class="btn btn-outline btn-small">
                                <i class="fa-solid fa-check"></i> Mark all read
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($notifications)): ?>
                        <div class="empty-msg">No notifications yet.</div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <div class="admin-book-row" style="align-items: flex-start;">
                                <div class="admin-book-info">
                                    <span class="admin-book-title"><?= htmlspecialchars($notification['Title'] ?? 'Library Notice') ?></span>
                                    <span class="admin-book-meta"><?= htmlspecialchars($notification['Message']) ?></span>
                                    <?php if (!empty($notification['BookTitle'])): ?>
                                        <span class="admin-book-meta">Related book: <?= htmlspecialchars($notification['BookTitle']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="admin-book-isbn">
                                    <?= htmlspecialchars(strtoupper($notification['Type'] ?? 'system')) ?>
                                </div>
                                <div class="admin-copy-count">
                                    <?= htmlspecialchars(date('M d, Y', strtotime($notification['CreatedAt']))) ?><br>
                                    <span style="color: <?= $notification['Status'] === 'unread' ? '#b91c1c' : '#475569' ?>; font-size: 12px;">
                                        <?= htmlspecialchars($notification['Status'] ?? 'read') ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
