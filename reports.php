<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

$parseDate = static function (string $value): ?string {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : null;
};

$fromInput = trim($_GET['from'] ?? '');
$toInput = trim($_GET['to'] ?? '');
$fromDate = $fromInput !== '' ? $parseDate($fromInput) : null;
$toDate = $toInput !== '' ? $parseDate($toInput) : null;
$filterError = '';

if ($fromInput !== '' && $fromDate === null) {
    $filterError = 'The start date is invalid.';
}
if ($toInput !== '' && $toDate === null) {
    $filterError = 'The end date is invalid.';
}
if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
    $filterError = 'The start date must be on or before the end date.';
    $fromDate = null;
    $toDate = null;
}

$conditions = [];
$dateParams = [];
if ($fromDate !== null) {
    $conditions[] = 'bt.TransactionDate >= ?';
    $dateParams[] = $fromDate;
}
if ($toDate !== null) {
    $conditions[] = 'bt.TransactionDate < DATE_ADD(?, INTERVAL 1 DAY)';
    $dateParams[] = $toDate;
}
$whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$bookCount = (int)$pdo->query("SELECT COUNT(*) FROM Books")->fetchColumn();
$memberCount = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();

$summaryStmt = $pdo->prepare("
    SELECT COUNT(*) AS TotalTransactions,
           COALESCE(SUM(COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out'), 0) AS Checkouts,
           COALESCE(SUM(COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out' AND bt.Status IN ('Active', 'Overdue')), 0) AS ActiveLoans,
           COALESCE(SUM(COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out' AND bt.Status IN ('Active', 'Overdue')
                       AND td.DueDate < CURDATE() AND td.ReturnDate IS NULL), 0) AS OverdueLoans,
           COALESCE(SUM(bt.TransactionType = 'Return' AND bt.Status = 'Pending'), 0) AS PendingReturns,
           COALESCE(SUM(bt.TransactionType = 'Renew' AND bt.Status = 'Pending'), 0) AS PendingRenewals,
           COALESCE(SUM(bt.TransactionType = 'Return' AND bt.Status = 'Completed'), 0) AS CompletedReturns,
           COALESCE(SUM(CASE WHEN f.Status = 'Unpaid' THEN f.Amount ELSE 0 END), 0) AS UnpaidFines,
           COALESCE(SUM(CASE WHEN f.Status = 'Paid' THEN f.Amount ELSE 0 END), 0) AS PaidFines
    FROM booktransactions bt
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    LEFT JOIN fines f ON f.TransactionID = bt.TransactionID
    $whereSql
");
$summaryStmt->execute($dateParams);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

$transactionsStmt = $pdo->prepare("
        SELECT bt.TransactionID,
            COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') AS TransactionType,
            bt.TransactionDate, bt.Status,
           b.Title,
           CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName,
           m.Email,
           td.DueDate, td.ReturnDate,
           CASE WHEN bt.TransactionType = 'Check Out'
                     AND bt.Status IN ('Active', 'Overdue')
                     AND td.DueDate < CURDATE() AND td.ReturnDate IS NULL
                THEN DATEDIFF(CURDATE(), td.DueDate) ELSE 0 END AS DaysOverdue,
           f.Amount AS FineAmount, f.Status AS FineStatus
    FROM booktransactions bt
    JOIN Books b ON b.BookID = bt.BookID
    JOIN Members m ON m.MemberID = bt.MemberID
    LEFT JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
    LEFT JOIN fines f ON f.TransactionID = bt.TransactionID
    $whereSql
    ORDER BY bt.TransactionDate ASC, bt.TransactionID ASC
");
$transactionsStmt->execute($dateParams);
$transactions = $transactionsStmt->fetchAll(PDO::FETCH_ASSOC);

$popularBooksStmt = $pdo->prepare("
    SELECT b.Title, COUNT(*) AS CheckoutCount
    FROM booktransactions bt
    JOIN Books b ON b.BookID = bt.BookID
    " . ($conditions ? $whereSql . " AND COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out'" : "WHERE COALESCE(NULLIF(bt.TransactionType, ''), 'Check Out') = 'Check Out'") . "
    GROUP BY b.BookID, b.Title
    ORDER BY CheckoutCount DESC, b.Title ASC
    LIMIT 5
");
$popularBooksStmt->execute($dateParams);
$popularBooks = $popularBooksStmt->fetchAll(PDO::FETCH_ASSOC);

$periodLabel = $fromDate || $toDate
    ? ($fromDate ? date('M d, Y', strtotime($fromDate)) : 'Beginning') . ' - ' . ($toDate ? date('M d, Y', strtotime($toDate)) : 'Today')
    : 'All available dates';
$exportParams = ['export' => 'csv'];
if ($fromDate !== null) {
    $exportParams['from'] = $fromDate;
}
if ($toDate !== null) {
    $exportParams['to'] = $toDate;
}
$exportUrl = 'reports.php?' . http_build_query($exportParams);

if (($_GET['export'] ?? '') === 'csv') {
    log_activity($pdo, 'Report Exported', 'Downloaded the circulation report for ' . $periodLabel . '.');
    $csvValue = static function ($value): string {
        $value = (string)($value ?? '');
        return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value;
    };

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="library-report-' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Library Circulation Report', 'Period', $periodLabel]);
    fputcsv($output, []);
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total catalog books', $bookCount]);
    fputcsv($output, ['Members', $memberCount]);
    fputcsv($output, ['Transactions in period', $summary['TotalTransactions']]);
    fputcsv($output, ['Checkouts', $summary['Checkouts']]);
    fputcsv($output, ['Active loans', $summary['ActiveLoans']]);
    fputcsv($output, ['Overdue loans', $summary['OverdueLoans']]);
    fputcsv($output, ['Pending return requests', $summary['PendingReturns']]);
    fputcsv($output, ['Pending renewal requests', $summary['PendingRenewals']]);
    fputcsv($output, ['Completed returns', $summary['CompletedReturns']]);
    fputcsv($output, ['Unpaid fines (Shs)', number_format((float)$summary['UnpaidFines'], 0, '.', '')]);
    fputcsv($output, ['Paid fines (Shs)', number_format((float)$summary['PaidFines'], 0, '.', '')]);
    fputcsv($output, []);
    fputcsv($output, ['Most Borrowed Books', 'Checkout Count']);
    foreach ($popularBooks as $popularBook) {
        fputcsv($output, array_map($csvValue, [$popularBook['Title'], $popularBook['CheckoutCount']]));
    }
    fputcsv($output, []);
    fputcsv($output, ['Transaction ID', 'Date', 'Member', 'Email', 'Book', 'Type', 'Status', 'Due Date', 'Return Date', 'Days Overdue', 'Fine Amount (Shs)', 'Fine Status']);

    foreach ($transactions as $transaction) {
        fputcsv($output, array_map($csvValue, [
            $transaction['TransactionID'],
            $transaction['TransactionDate'],
            $transaction['MemberName'],
            $transaction['Email'],
            $transaction['Title'],
            $transaction['TransactionType'],
            $transaction['Status'],
            $transaction['DueDate'],
            $transaction['ReturnDate'],
            $transaction['DaysOverdue'],
            $transaction['FineAmount'],
            $transaction['FineStatus'],
        ]));
    }

    fclose($output);
    exit;
}

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Librarian Dashboard</span>
        <h1>Library Reports</h1>
        <p>Circulation, loan status, and fine activity for <?= htmlspecialchars($periodLabel) ?>.</p>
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
                <a class="active" href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
            <section class="admin-panel">
                <div class="panel-head report-head">
                    <div>
                        <span class="section-tag">Report Period</span>
                        <h2><?= htmlspecialchars($periodLabel) ?></h2>
                    </div>
                    <div class="report-actions no-print">
                        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($exportUrl) ?>">
                            <i class="fa-solid fa-file-csv"></i> Export CSV
                        </a>
                        <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">
                            <i class="fa-solid fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <?php if ($filterError !== ''): ?>
                    <p class="report-filter-error" role="alert"><?= htmlspecialchars($filterError) ?></p>
                <?php endif; ?>

                <form class="report-filter no-print" method="GET" action="reports.php">
                    <label>
                        From
                        <input type="date" name="from" value="<?= htmlspecialchars($fromDate ?? $fromInput) ?>">
                    </label>
                    <label>
                        To
                        <input type="date" name="to" value="<?= htmlspecialchars($toDate ?? $toInput) ?>">
                    </label>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-filter"></i> Apply</button>
                    <a class="btn btn-outline btn-sm" href="reports.php">Clear</a>
                </form>

                <div class="report-print-heading">
                    <h1>Library Circulation Report</h1>
                    <p>Period: <?= htmlspecialchars($periodLabel) ?> · Generated <?= date('M d, Y H:i') ?></p>
                    <p>Catalog books: <?= $bookCount ?> · Members: <?= $memberCount ?></p>
                </div>

                <div class="dashboard-stats-grid">
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-list-ol"></i></span>
                        <div>
                            <span class="stat-label">Transactions</span>
                            <span class="stat-value"><?= (int)$summary['TotalTransactions'] ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-arrows-rotate"></i></span>
                        <div>
                            <span class="stat-label">Active Loans</span>
                            <span class="stat-value"><?= (int)$summary['ActiveLoans'] ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                        <div>
                            <span class="stat-label">Overdue Loans</span>
                            <span class="stat-value"><?= (int)$summary['OverdueLoans'] ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-rotate-left"></i></span>
                        <div>
                            <span class="stat-label">Pending Returns</span>
                            <span class="stat-value"><?= (int)$summary['PendingReturns'] ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                        <div>
                            <span class="stat-label">Pending Renewals</span>
                            <span class="stat-value"><?= (int)$summary['PendingRenewals'] ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-book-open"></i></span>
                        <div>
                            <span class="stat-label">Completed Returns</span>
                            <span class="stat-value"><?= (int)$summary['CompletedReturns'] ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></span>
                        <div>
                            <span class="stat-label">Unpaid Fines</span>
                            <span class="stat-value">Shs <?= number_format((float)$summary['UnpaidFines']) ?></span>
                        </div>
                    </div>
                    <div class="dashboard-stat-card">
                        <span class="stat-icon"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <span class="stat-label">Paid Fines</span>
                            <span class="stat-value">Shs <?= number_format((float)$summary['PaidFines']) ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Collection</span>
                        <h2>Most Borrowed Books</h2>
                    </div>
                </div>
                <?php if (empty($popularBooks)): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-book"></i>
                        <h3>No checkouts in this period</h3>
                        <p>Borrowed titles will appear here when there is activity.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead><tr><th>Rank</th><th>Book</th><th>Checkouts</th></tr></thead>
                            <tbody>
                                <?php foreach ($popularBooks as $index => $book): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($book['Title']) ?></td>
                                        <td><?= (int)$book['CheckoutCount'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Circulation Detail</span>
                        <h2>Transactions (<?= count($transactions) ?>)</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($transactions)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-file-lines"></i>
                            <h3>No transactions found</h3>
                            <p>There is no circulation activity for the selected period.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table report-detail-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Member</th>
                                        <th>Book</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                        <th>Returned</th>
                                        <th>Days Late</th>
                                        <th>Fine</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $rowNumber = 1; ?>
                                    <?php foreach ($transactions as $txn): ?>
                                        <tr>
                                            <td><?= $rowNumber++ ?></td>
                                            <td><?= htmlspecialchars(date('M d, Y', strtotime($txn['TransactionDate']))) ?></td>
                                            <td><?= htmlspecialchars($txn['MemberName']) ?><br><small><?= htmlspecialchars($txn['Email']) ?></small></td>
                                            <td><?= htmlspecialchars($txn['Title']) ?></td>
                                            <td><?= htmlspecialchars($txn['TransactionType']) ?></td>
                                            <td>
                                                <?php
                                                    $statusText = !empty($txn['Status']) ? $txn['Status'] : 'Unknown';
                                                    $statusClass = match (strtolower($statusText)) {
                                                        'active' => 'status-active',
                                                        'pending' => 'status-pending',
                                                        'completed' => 'status-returned',
                                                        'overdue' => 'status-overdue',
                                                        default => 'status-neutral',
                                                    };
                                                ?>
                                                <span class="status <?= $statusClass ?>"><?= htmlspecialchars($statusText) ?></span>
                                            </td>
                                            <td><?= !empty($txn['DueDate']) ? htmlspecialchars(date('M d, Y', strtotime($txn['DueDate']))) : '—' ?></td>
                                            <td><?= !empty($txn['ReturnDate']) ? htmlspecialchars(date('M d, Y', strtotime($txn['ReturnDate']))) : '—' ?></td>
                                            <td><?= (int)$txn['DaysOverdue'] ?></td>
                                            <td>
                                                <?= $txn['FineAmount'] !== null ? 'Shs ' . number_format((float)$txn['FineAmount']) . ' (' . htmlspecialchars($txn['FineStatus']) . ')' : '—' ?>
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

<?php require_once 'includes/footer.php'; ?>
