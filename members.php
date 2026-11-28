<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Administrator access required.');
    }

    try {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Your session expired. Refresh the page and try again.');
        }

        $memberId = (int)($_POST['member_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        if ($memberId <= 0) {
            throw new RuntimeException('Select a valid member account.');
        }

        if ($action === 'toggle_member') {
            $stmt = $pdo->prepare("SELECT MemberID, Firstname, Lastname, Email, IsActive FROM members WHERE MemberID = ?");
            $stmt->execute([$memberId]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$member) {
                throw new RuntimeException('Member account not found.');
            }

            $newStatus = (int)$member['IsActive'] === 1 ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE members SET IsActive = ? WHERE MemberID = ?");
            $stmt->execute([$newStatus, $memberId]);
            $actionName = $newStatus === 1 ? 'Member Reactivated' : 'Member Deactivated';
            log_activity($pdo, $actionName, sprintf('Member #%d (%s %s, %s) %s.', $memberId, $member['Firstname'], $member['Lastname'], $member['Email'], $newStatus ? 'reactivated' : 'deactivated'));
            $_SESSION['flash_success'] = 'Member ' . ($newStatus ? 'reactivated' : 'deactivated') . '.';
        } elseif ($action === 'delete_member') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT MemberID, Firstname, Lastname, Email FROM members WHERE MemberID = ? FOR UPDATE");
            $stmt->execute([$memberId]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$member) {
                throw new RuntimeException('Member account not found.');
            }

            $references = [
                'loans and requests' => 'SELECT COUNT(*) FROM booktransactions WHERE MemberID = ?',
                'fines' => 'SELECT COUNT(*) FROM fines WHERE MemberID = ?',
                'reviews' => 'SELECT COUNT(*) FROM reviews WHERE MemberID = ?',
            ];
            foreach ($references as $description => $query) {
                $referenceStmt = $pdo->prepare($query);
                $referenceStmt->execute([$memberId]);
                if ((int)$referenceStmt->fetchColumn() > 0) {
                    throw new RuntimeException('This member has ' . $description . ' on record. Deactivate the account to preserve library history.');
                }
            }

            $stmt = $pdo->prepare("DELETE FROM members WHERE MemberID = ?");
            $stmt->execute([$memberId]);
            log_activity($pdo, 'Member Deleted', sprintf('Deleted member #%d (%s %s, %s); no circulation, fine, or review records were attached.', $memberId, $member['Firstname'], $member['Lastname'], $member['Email']));
            $pdo->commit();
            $_SESSION['flash_success'] = 'Member account permanently deleted.';
        } else {
            throw new RuntimeException('Unknown member-management action.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e instanceof PDOException
            ? 'Unable to save the member change. Please try again.'
            : $e->getMessage();
    }

    header('Location: members.php');
    exit;
}

$stmt = $pdo->query("
    SELECT MemberID, Firstname, Lastname, Address, ContactNumber, Email, IsActive, CreatedAt
    FROM members
    ORDER BY Firstname ASC, Lastname ASC
");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Librarian Dashboard</span>
        <h1>Member Directory</h1>
        <p>View member contact details and manage account status.</p>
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
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="manage_users.php"><i class="fa-solid fa-user-gear"></i> Staff Users</a>
                <?php endif; ?>
                <a class="active" href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content reveal">
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="admin-panel" style="background: #fee2e2; border-left: 4px solid #991b1b;">
                    <p style="color: #991b1b; margin: 0;"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?></p>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="admin-panel" style="background: #dcfce7; border-left: 4px solid #166534;">
                    <p style="color: #166534; margin: 0;"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?></p>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Members</span>
                        <h2>All Registered Members</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php if (empty($members)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-users"></i>
                            <h3>No members found</h3>
                            <p>No registered members are available.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Address</th>
                                        <th>Contact</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                                            <th>Actions</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $member): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($member['Firstname'] ?? '') ?> <?= htmlspecialchars($member['Lastname'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($member['Address'] ?? 'Not provided') ?></td>
                                            <td><?= htmlspecialchars($member['ContactNumber'] ?? 'Not provided') ?></td>
                                            <td><?= htmlspecialchars($member['Email'] ?? 'Not provided') ?></td>
                                            <td><span class="status <?= (int)$member['IsActive'] === 1 ? 'status-active' : 'status-neutral' ?>"><?= (int)$member['IsActive'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                                            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                                                <td>
                                                    <div class="admin-user-actions">
                                                        <form method="POST" action="members.php">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                            <input type="hidden" name="action" value="toggle_member">
                                                            <input type="hidden" name="member_id" value="<?= (int)$member['MemberID'] ?>">
                                                            <button class="btn btn-sm <?= (int)$member['IsActive'] === 1 ? 'btn-outline' : 'btn-primary' ?>" type="submit"><?= (int)$member['IsActive'] === 1 ? 'Deactivate' : 'Reactivate' ?></button>
                                                        </form>
                                                        <form method="POST" action="members.php" onsubmit="return confirm('Permanently delete this member? Accounts with loans, fines, or reviews cannot be deleted.');">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                            <input type="hidden" name="action" value="delete_member">
                                                            <input type="hidden" name="member_id" value="<?= (int)$member['MemberID'] ?>">
                                                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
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
