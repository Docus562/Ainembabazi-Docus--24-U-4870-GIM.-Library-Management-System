<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin Auth Guard
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['flash_error'] = 'Access restricted to system administrators.';
    header('Location: login.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 50;

$filters = [];
$filterParams = [];
if ($search !== '') {
    $filters[] = '(ActorName LIKE ? OR ActionName LIKE ? OR Details LIKE ? OR IPAddress LIKE ?)';
    $searchTerm = '%' . $search . '%';
    array_push($filterParams, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}
if ($roleFilter !== '') {
    $filters[] = 'ActorRole = ?';
    $filterParams[] = $roleFilter;
}
if ($actionFilter !== '') {
    $filters[] = 'ActionName = ?';
    $filterParams[] = $actionFilter;
}
$whereSql = $filters ? 'WHERE ' . implode(' AND ', $filters) : '';

$replaceBookIdsWithTitles = static function (array &$logs) use ($pdo): void {
    $bookIds = [];
    foreach ($logs as $log) {
        if (preg_match_all('/\bBook ID\s+(\d+)\b/i', (string)($log['Details'] ?? ''), $matches)) {
            foreach ($matches[1] as $bookId) {
                $bookIds[] = (int)$bookId;
            }
        }
    }
    $bookIds = array_values(array_unique($bookIds));
    $bookTitles = [];
    if ($bookIds) {
        $placeholders = implode(',', array_fill(0, count($bookIds), '?'));
        $bookStmt = $pdo->prepare("SELECT BookID, Title FROM books WHERE BookID IN ($placeholders)");
        $bookStmt->execute($bookIds);
        foreach ($bookStmt->fetchAll(PDO::FETCH_ASSOC) as $book) {
            $bookTitles[(int)$book['BookID']] = $book['Title'];
        }
    }
    foreach ($logs as &$log) {
        $log['Details'] = preg_replace_callback(
            '/\bBook ID\s+(\d+)\b/i',
            static fn(array $matches): string => 'Book: ' . ($bookTitles[(int)$matches[1]] ?? 'Unknown book'),
            (string)($log['Details'] ?? '')
        );
    }
    unset($log);
};

if (($_GET['export'] ?? '') === 'xls') {
    log_activity($pdo, 'Activity Log Exported', 'Downloaded the filtered activity log as an Excel workbook.');
    $exportStmt = $pdo->prepare("SELECT CreatedAt, ActorName, ActorRole, ActionName, Details
        FROM activity_logs $whereSql ORDER BY CreatedAt ASC, ActivityID ASC");
    $exportStmt->execute($filterParams);
    $exportLogs = $exportStmt->fetchAll(PDO::FETCH_ASSOC);
    $replaceBookIdsWithTitles($exportLogs);

    $xmlValue = static function ($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="activity-log-' . date('Y-m-d') . '.xls"');
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<?mso-application progid="Excel.Sheet"?>';
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
    echo '<Styles><Style ss:ID="Header"><Font ss:Bold="1"/></Style></Styles>';
    echo '<Worksheet ss:Name="Activity Log"><Table>';
    echo '<Row>';
    foreach (['Timestamp', 'Actor', 'Role', 'Action', 'Details'] as $heading) {
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $xmlValue($heading) . '</Data></Cell>';
    }
    echo '</Row>';
    foreach ($exportLogs as $log) {
        echo '<Row>';
        foreach ([
            $log['CreatedAt'],
            $log['ActorName'],
            $log['ActorRole'],
            $log['ActionName'],
            $log['Details'],
        ] as $value) {
            echo '<Cell><Data ss:Type="String">' . $xmlValue($value) . '</Data></Cell>';
        }
        echo '</Row>';
    }
    echo '</Table></Worksheet></Workbook>';
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs $whereSql");
$countStmt->execute($filterParams);
$totalLogs = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalLogs / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$roles = $pdo->query("SELECT DISTINCT ActorRole FROM activity_logs ORDER BY ActorRole")->fetchAll(PDO::FETCH_COLUMN);
$actions = $pdo->query("SELECT DISTINCT ActionName FROM activity_logs ORDER BY ActionName")->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare("SELECT * FROM activity_logs $whereSql ORDER BY CreatedAt ASC, ActivityID ASC LIMIT ? OFFSET ?");
foreach ($filterParams as $index => $value) {
    $stmt->bindValue($index + 1, $value, PDO::PARAM_STR);
}
$stmt->bindValue(count($filterParams) + 1, $pageSize, PDO::PARAM_INT);
$stmt->bindValue(count($filterParams) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
$replaceBookIdsWithTitles($logs);

$exportParams = ['export' => 'xls'];
if ($search !== '') {
    $exportParams['q'] = $search;
}
if ($roleFilter !== '') {
    $exportParams['role'] = $roleFilter;
}
if ($actionFilter !== '') {
    $exportParams['action'] = $actionFilter;
}
$exportUrl = 'activity_log.php?' . http_build_query($exportParams);

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">System Security</span>
        <h1>Audit & Activity Log</h1>
        <p>Complete system audit trail for security compliance and accountability.</p>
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
                <a href="admin_dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="books.php"><i class="fa-solid fa-book-open"></i> Catalog</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a class="active" href="activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Audit Trail</span>
                        <h2>System Events</h2>
                        <p class="admin-book-meta">Showing <?= $totalLogs === 0 ? 0 : $offset + 1 ?>–<?= min($offset + $pageSize, $totalLogs) ?> of <?= $totalLogs ?> events</p>
                    </div>
                    <a class="btn btn-outline btn-sm no-print" href="<?= htmlspecialchars($exportUrl) ?>">
                        <i class="fa-solid fa-file-excel"></i> Download Excel
                    </a>
                </div>

                <form class="report-filter no-print" method="GET" action="activity_log.php">
                    <label>
                        Search events
                        <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Actor, action, details, or IP">
                    </label>
                    <label>
                        Role
                        <select name="role">
                            <option value="">All roles</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= htmlspecialchars($role) ?>" <?= $roleFilter === $role ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($role)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Action
                        <select name="action">
                            <option value="">All actions</option>
                            <?php foreach ($actions as $action): ?>
                                <option value="<?= htmlspecialchars($action) ?>" <?= $actionFilter === $action ? 'selected' : '' ?>><?= htmlspecialchars($action) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a class="btn btn-outline btn-sm" href="activity_log.php">Clear</a>
                </form>

                <div class="table-responsive" style="margin-top: 15px;">
                    <table class="admin-table">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left;">
                                <th style="padding: 10px;">Timestamp</th>
                                <th style="padding: 10px;">Actor</th>
                                <th style="padding: 10px;">Role</th>
                                <th style="padding: 10px;">Action</th>
                                <th style="padding: 10px;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr><td colspan="5">No activity matches these filters.</td></tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td style="white-space: nowrap;"><?= htmlspecialchars(date('M d, Y H:i:s', strtotime($log['CreatedAt']))) ?></td>
                                        <td><strong><?= htmlspecialchars($log['ActorName']) ?></strong></td>
                                        <td><span class="status status-neutral"><?= htmlspecialchars(ucfirst($log['ActorRole'])) ?></span></td>
                                        <td><strong><?= htmlspecialchars($log['ActionName']) ?></strong></td>
                                        <td><?= htmlspecialchars($log['Details'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="report-pagination" aria-label="Activity log pages">
                        <?php if ($page > 1): ?>
                            <a class="btn btn-outline btn-sm" href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>">Previous</a>
                        <?php endif; ?>
                        <span>Page <?= $page ?> of <?= $totalPages ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a class="btn btn-outline btn-sm" href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>">Next</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>