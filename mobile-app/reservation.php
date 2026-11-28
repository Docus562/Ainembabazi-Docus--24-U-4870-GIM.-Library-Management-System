<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

$reservations = $pdo->query("
    SELECT bt.TransactionID, bt.BookID, bt.TransactionDate, b.Title,
           m.Firstname, m.Lastname, m.Email
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    WHERE bt.TransactionType = 'Reserve' AND bt.Status = 'Pending'
    ORDER BY b.Title ASC, bt.TransactionDate ASC, bt.TransactionID ASC
")->fetchAll(PDO::FETCH_ASSOC);

$reservationPositions = [];
foreach ($reservations as &$reservation) {
    $reservationBookId = (int)$reservation['BookID'];
    $reservationPositions[$reservationBookId] = ($reservationPositions[$reservationBookId] ?? 0) + 1;
    $reservation['QueuePosition'] = $reservationPositions[$reservationBookId];
}
unset($reservation);

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Library Circulation</span>
        <h1>Reservation Queue</h1>
        <p>Members waiting for reserved books, listed in queue order for each title.</p>
    </div>
</section>

<section class="admin-page">
    <div class="container admin-grid">
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title">
                <i class="fa-solid fa-shield-halved"></i>
                <span><?= ($_SESSION['role'] ?? '') === 'admin' ? 'Admin Menu' : 'Librarian Menu' ?></span>
            </div>
            <nav class="admin-menu">
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'librarian_dashboard.php' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="books.php"><i class="fa-solid fa-book-open"></i> View Catalog</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a class="active" href="reservation.php"><i class="fa-solid fa-bookmark"></i> Reservation Queue</a>
                <a href="manage/manage_returns.php"><i class="fa-solid fa-rotate-left"></i> Manage Returns</a>
                <a href="manage_renewals.php"><i class="fa-solid fa-clock-rotate-left"></i> Manage Renewals</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Pending Reservations</span>
                        <h2>Members Waiting in Queue (<?= count($reservations) ?>)</h2>
                    </div>
                    <a href="transactions.php" class="btn btn-outline">Manage Pickups</a>
                </div>
                <div class="admin-book-list">
                    <?php if (empty($reservations)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-bookmark"></i>
                            <h3>No members waiting in the queue</h3>
                            <p>Pending member reservations will appear here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($reservations as $reservation): ?>
                            <div class="admin-book-row">
                                <div class="admin-book-info">
                                    <span class="admin-book-title"><?= htmlspecialchars($reservation['Title']) ?></span>
                                    <span class="admin-book-meta"><?= htmlspecialchars($reservation['Firstname'] . ' ' . $reservation['Lastname']) ?> · <?= htmlspecialchars($reservation['Email']) ?></span>
                                    <span class="admin-book-meta">Queue position #<?= (int)$reservation['QueuePosition'] ?> · Reserved <?= date('M d, Y H:i', strtotime($reservation['TransactionDate'])) ?></span>
                                </div>
                                <div class="admin-copy-count"><span class="status status-pending">Waiting</span></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
