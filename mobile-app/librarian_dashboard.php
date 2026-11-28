<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. AUTHENTICATION & ROLE GUARD
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

require_once 'includes/header.php';

// 2. DASHBOARD COUNTERS
$bookCount = (int)$pdo->query("SELECT COUNT(*) FROM Books")->fetchColumn();
$memberCount = (int)$pdo->query("SELECT COUNT(*) FROM Members")->fetchColumn();
$activeBorrowCount = (int)$pdo->query("SELECT COUNT(*) FROM booktransactions WHERE Status = 'Active'")->fetchColumn();

$pendingBorrowRequests = $pdo->query("
    SELECT bt.TransactionID, bt.TransactionDate, b.Title,
           m.Firstname, m.Lastname, m.Email, td.DueDate
    FROM booktransactions bt
    JOIN books b ON b.BookID = bt.BookID
    JOIN members m ON m.MemberID = bt.MemberID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.TransactionType = 'Check Out' AND bt.Status = 'Pending'
    ORDER BY bt.TransactionDate ASC, bt.TransactionID ASC
")->fetchAll(PDO::FETCH_ASSOC);
$pendingBorrowCount = count($pendingBorrowRequests);
$pendingReservationCount = (int)$pdo->query("SELECT COUNT(*) FROM booktransactions WHERE TransactionType = 'Reserve' AND Status = 'Pending'")->fetchColumn();
$pendingReturnCount = (int)$pdo->query("
    SELECT COUNT(*)
    FROM booktransactions bt
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    WHERE bt.Status = 'Pending'
      AND (
          bt.TransactionType = 'Return'
          OR (NULLIF(TRIM(bt.TransactionType), '') IS NULL AND td.Remarks LIKE 'Return request awaiting librarian approval%')
      )
")->fetchColumn();
$pendingRenewalCount = (int)$pdo->query("SELECT COUNT(*) FROM booktransactions WHERE TransactionType = 'Renew' AND Status = 'Pending'")->fetchColumn();
$pendingWorkCount = $pendingBorrowCount + $pendingReservationCount + $pendingReturnCount + $pendingRenewalCount;

// 3. FETCH RECENT UNIQUE TITLES WITH COMBINED AVAILABLE COPIES
$recentBooks = $pdo->query("
    SELECT MAX(b.BookID) AS BookID,
           MAX(b.Title) AS Title,
           MAX(b.ISBN) AS ISBN,
           SUM(COALESCE(b.AvailableCopies, 0)) AS TotalCopies,
           MAX(a.AuthorName) AS AuthorName,
           MAX(c.CategoryName) AS CategoryName
    FROM Books b
    LEFT JOIN Authors a ON b.AuthorID = a.AuthorID
    LEFT JOIN Categories c ON b.CategoryID = c.CategoryID
    GROUP BY CASE
        WHEN NULLIF(TRIM(b.ISBN), '') IS NOT NULL THEN
            CONCAT('isbn:', LOWER(REPLACE(REPLACE(TRIM(b.ISBN), '-', ''), ' ', '')))
        ELSE
            CONCAT('title:', LOWER(TRIM(b.Title)), '|author:', LOWER(TRIM(COALESCE(a.AuthorName, ''))), '|category:', LOWER(TRIM(COALESCE(c.CategoryName, ''))))
    END
    ORDER BY MAX(b.BookID) DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$recentReviews = $pdo->query("
    SELECT r.Rating, r.ReviewText, r.ReviewDate,
           b.Title AS BookTitle,
           CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName
    FROM reviews r
    JOIN books b ON b.BookID = r.BookID
    JOIN members m ON m.MemberID = r.MemberID
    ORDER BY r.ReviewDate DESC, r.ReviewID DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Librarian Dashboard</span>
        <h1>Welcome, <?= htmlspecialchars($_SESSION['firstname'] ?? 'Librarian') ?>!</h1>
        <p>Book circulation, member services, and management overview.</p>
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
</div>

<section class="admin-page">
    <div class="container admin-grid">
        <!-- SIDEBAR NAVIGATION -->
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title">
                <i class="fa-solid fa-shield-halved"></i>
                <span><?= $_SESSION['role'] === 'admin' ? 'Admin Menu' : 'Librarian Menu' ?></span>
            </div>
            <nav class="admin-menu">
                <a class="active" href="librarian_dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="books.php"><i class="fa-solid fa-book-open"></i> View Catalog</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reservation.php"><i class="fa-solid fa-bookmark"></i> Reservation Queue</a>
                
                <!-- CIRCULATION MANAGEMENT LINKS (LOCATED IN manage/ FOLDER) -->
                <a href="manage/manage_returns.php"><i class="fa-solid fa-rotate-left"></i> Manage Returns</a>
                <a href="manage_renewals.php"><i class="fa-solid fa-clock-rotate-left"></i> Manage Renewals</a>
                <a href="manage/manage_fines.php"><i class="fa-solid fa-file-invoice-dollar"></i> Manage Fines</a>
                <a href="manage/manage_messages.php"><i class="fa-solid fa-envelope"></i> Member Messages</a>
                
                <a href="reports.php"><i class="fa-solid fa-chart-line"></i> Reports</a>
                
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
                <?php endif; ?>
                
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <!-- MAIN DASHBOARD CONTENT -->
        <main class="admin-content">
            <?php if ($pendingWorkCount > 0): ?>
                <div class="alert alert-error dashboard-request-alert" role="alert">
                    <i class="fa-solid fa-bell" aria-hidden="true"></i>
                    <div>
                        <strong>You have <?= $pendingWorkCount ?> request<?= $pendingWorkCount === 1 ? '' : 's' ?> to work on</strong>
                        <div class="dashboard-request-links">
                            <?php if ($pendingBorrowCount > 0): ?><a class="btn btn-sm btn-outline" href="transactions.php">Borrow requests (<?= $pendingBorrowCount ?>)</a><?php endif; ?>
                            <?php if ($pendingReservationCount > 0): ?><a class="btn btn-sm btn-outline" href="reservation.php">Reservation queue (<?= $pendingReservationCount ?>)</a><?php endif; ?>
                            <?php if ($pendingReturnCount > 0): ?><a class="btn btn-sm btn-outline" href="manage/manage_returns.php">Returns (<?= $pendingReturnCount ?>)</a><?php endif; ?>
                            <?php if ($pendingRenewalCount > 0): ?><a class="btn btn-sm btn-outline" href="manage_renewals.php">Renewals (<?= $pendingRenewalCount ?>)</a><?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    No pending requests to work on.
                </div>
            <?php endif; ?>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Borrow Requests</span>
                        <h2>Pending Member Requests</h2>
                    </div>
                    <a href="transactions.php" class="btn btn-outline">All Transactions</a>
                </div>
                <div class="admin-book-list">
                    <?php if (empty($pendingBorrowRequests)): ?>
                        <div class="empty-state">
                            <h3>No pending borrow requests</h3>
                            <p>New member requests will appear here for review.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingBorrowRequests as $request): ?>
                            <div class="admin-book-row">
                                <div class="admin-book-info">
                                    <span class="admin-book-title"><?= htmlspecialchars($request['Title']) ?></span>
                                    <span class="admin-book-meta">
                                        <?= htmlspecialchars($request['Firstname'] . ' ' . $request['Lastname']) ?>
                                        · <?= htmlspecialchars($request['Email']) ?>
                                    </span>
                                    <span class="admin-book-meta">
                                        Requested <?= date('M d, Y H:i', strtotime($request['TransactionDate'])) ?>
                                        · Due if approved: <?= !empty($request['DueDate']) ? date('M d, Y', strtotime($request['DueDate'])) : date('M d, Y', strtotime('+7 days')) ?>
                                    </span>
                                </div>
                                <form method="POST" action="transactions.php" style="display: inline-flex; gap: 8px;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="request_id" value="<?= (int)$request['TransactionID'] ?>">
                                    <input type="hidden" name="review_borrow" value="1">
                                    <input type="hidden" name="return_to_librarian_dashboard" value="1">
                                    <button type="submit" name="action" value="approve" class="btn btn-sm btn-primary">Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline" onclick="return confirm('Decline this borrow request?');">Decline</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- OVERVIEW STATS -->
            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Overview</span>
                        <h2>Circulation Metrics</h2>
                    </div>
                    <a href="books.php" class="btn btn-outline"><i class="fa-solid fa-book-open"></i> Browse Books</a>
                </div>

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
                            <span class="stat-label">Active Loans</span>
                            <span class="stat-value"><?= $activeBorrowCount ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <p class="admin-book-meta" id="chartRefreshStatus" role="status">Loading live chart data...</p>
            <div class="librarian-chart-grid">
                <section class="admin-panel librarian-chart-panel">
                    <div class="panel-head">
                        <div>
                            <span class="section-tag">Overdue</span>
                            <h2>Overdue Loans by Title</h2>
                        </div>
                    </div>
                    <div class="librarian-chart-frame">
                        <canvas id="overdueBooksChart" role="img" aria-label="Overdue loans grouped by book title" hidden></canvas>
                        <div class="chart-empty" id="overdueBooksEmpty">Loading chart data...</div>
                    </div>
                </section>

                <section class="admin-panel librarian-chart-panel">
                    <div class="panel-head">
                        <div>
                            <span class="section-tag">Popular Titles</span>
                            <h2>Most Borrowed Books</h2>
                        </div>
                    </div>
                    <div class="librarian-chart-frame">
                        <canvas id="popularTitlesChart" role="img" aria-label="Most borrowed book titles" hidden></canvas>
                        <div class="chart-empty" id="popularTitlesEmpty">Loading chart data...</div>
                    </div>
                </section>

                <section class="admin-panel librarian-chart-panel librarian-chart-panel-wide">
                    <div class="panel-head">
                        <div>
                            <span class="section-tag">Circulation Trend</span>
                            <h2>Monthly Checkouts</h2>
                        </div>
                    </div>
                    <div class="librarian-chart-frame librarian-chart-frame-wide">
                        <canvas id="circulationTrendChart" role="img" aria-label="Monthly checkouts over the last six months" hidden></canvas>
                        <div class="chart-empty" id="circulationTrendEmpty">Loading chart data...</div>
                    </div>
                </section>
            </div>

            <!-- RECENT MEMBER REVIEWS -->
            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Member Feedback</span>
                        <h2>Recently Submitted Reviews</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($recentReviews)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-star"></i>
                            <h3>No reviews yet</h3>
                            <p>Member reviews will appear here after they are submitted.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentReviews as $review): ?>
                            <div class="admin-book-row">
                                <div class="admin-book-info">
                                    <span class="admin-book-title"><?= htmlspecialchars($review['BookTitle']) ?></span>
                                    <span class="admin-book-meta">
                                        <?= htmlspecialchars($review['MemberName']) ?> · <?= (int)$review['Rating'] ?>/5 · <?= date('M d, Y', strtotime($review['ReviewDate'])) ?>
                                    </span>
                                    <p><?= nl2br(htmlspecialchars($review['ReviewText'])) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- RECENT CATALOG BOOKS -->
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
                            <div class="admin-book-isbn"><?= htmlspecialchars($book['ISBN'] ?? 'N/A') ?></div>
                            <div class="admin-copy-count"><?= (int)$book['TotalCopies'] ?> total copies</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const chartTickFont = { family: 'Poppins, sans-serif', size: 11 };
const chartInstances = {};
const chartRefreshStatus = document.getElementById('chartRefreshStatus');

function shortChartLabel(value) {
    return value.length > 28 ? value.slice(0, 25) + '...' : value;
}

function updateTitleBarChart(canvasId, emptyId, series, color, emptyMessage) {
    const canvas = document.getElementById(canvasId);
    const emptyState = document.getElementById(emptyId);
    if (!canvas || !emptyState) return;

    if (!series.labels.length) {
        if (chartInstances[canvasId]) {
            chartInstances[canvasId].destroy();
            delete chartInstances[canvasId];
        }
        canvas.hidden = true;
        emptyState.textContent = emptyMessage;
        emptyState.hidden = false;
        return;
    }

    canvas.hidden = false;
    emptyState.hidden = true;
    if (chartInstances[canvasId]) {
        chartInstances[canvasId].data.labels = series.labels;
        chartInstances[canvasId].data.datasets[0].data = series.values;
        chartInstances[canvasId].update('none');
        return;
    }

    chartInstances[canvasId] = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: series.labels,
            datasets: [{
                data: series.values,
                backgroundColor: color,
                borderRadius: 4,
                maxBarThickness: 28,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        font: chartTickFont,
                        callback: value => Number.isInteger(value) ? value : '',
                    },
                    grid: { color: '#e2e8f0' },
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        font: chartTickFont,
                            callback: function (value) { return shortChartLabel(this.getLabelForValue(value)); },
                    },
                            grid: { display: false, color: '#e2e8f0' },
                },
            },
        },
    });
}

const circulationCanvas = document.getElementById('circulationTrendChart');
const circulationEmpty = document.getElementById('circulationTrendEmpty');
function updateCirculationChart(series) {
    if (!circulationCanvas || !circulationEmpty) return;
    circulationCanvas.hidden = false;
    circulationEmpty.hidden = true;
    if (chartInstances.circulation) {
        chartInstances.circulation.data.labels = series.labels;
        chartInstances.circulation.data.datasets[0].data = series.values;
        chartInstances.circulation.update('none');
        return;
    }

    chartInstances.circulation = new Chart(circulationCanvas, {
        type: 'line',
        data: {
            labels: series.labels,
            datasets: [{
                label: 'Checkouts',
                data: series.values,
                borderColor: '#d97706',
                backgroundColor: 'rgba(217, 119, 6, 0.14)',
                fill: true,
                tension: 0.28,
                pointRadius: 4,
                pointHoverRadius: 6,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { font: chartTickFont }, grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0, font: chartTickFont }, grid: { color: '#e2e8f0' } },
            },
        },
    });
}

async function refreshDashboardCharts() {
    if (typeof Chart === 'undefined') {
        chartRefreshStatus.textContent = 'Charts could not load. Check your internet connection.';
        return;
    }

    try {
        const response = await fetch('librarian_dashboard_stats.php', { cache: 'no-store' });
        if (!response.ok) throw new Error('Chart data request failed.');
        const data = await response.json();

        updateTitleBarChart('overdueBooksChart', 'overdueBooksEmpty', data.overdue, '#dc2626', 'No books are currently overdue.');
        updateTitleBarChart('popularTitlesChart', 'popularTitlesEmpty', data.popular, '#0f766e', 'Checkout activity will appear here.');
        updateCirculationChart(data.circulation);
        chartRefreshStatus.textContent = 'Statistics updated at ' + new Date().toLocaleTimeString() + '. Refreshes every 30 seconds.';
    } catch (error) {
        chartRefreshStatus.textContent = 'Could not refresh chart data. Retrying in 30 seconds.';
    }
}

refreshDashboardCharts();
window.setInterval(() => {
    if (!document.hidden) refreshDashboardCharts();
}, 30000);
</script>

<?php require_once 'includes/footer.php'; ?>