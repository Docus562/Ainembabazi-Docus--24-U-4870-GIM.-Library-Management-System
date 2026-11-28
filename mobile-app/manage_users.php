<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['flash_error'] = 'Access restricted to system administrators.';
    header('Location: login.php');
    exit;
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Your session expired. Refresh the page and try again.');
        }

        $action = $_POST['action'] ?? '';
        if ($action === 'create_user') {
            $firstname = trim($_POST['firstname'] ?? '');
            $lastname = trim($_POST['lastname'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = $_POST['role'] ?? '';
            $password = $_POST['password'] ?? '';

            if ($firstname === '' || strlen($firstname) > 80 || $lastname === '' || strlen($lastname) > 80) {
                throw new RuntimeException('Enter first and last names (up to 80 characters each).');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
                throw new RuntimeException('Enter a valid email address (up to 120 characters).');
            }
            if (!in_array($role, ['admin', 'librarian'], true)) {
                throw new RuntimeException('Select a valid staff role.');
            }
            if (strlen($password) < 10 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
                throw new RuntimeException('Password must be at least 10 characters and include a letter and a number.');
            }

            $duplicateStmt = $pdo->prepare("SELECT Email FROM users WHERE Email = ? UNION ALL SELECT Email FROM members WHERE Email = ? LIMIT 1");
            $duplicateStmt->execute([$email, $email]);
            if ($duplicateStmt->fetchColumn()) {
                throw new RuntimeException('An account with that email already exists.');
            }

            $stmt = $pdo->prepare("INSERT INTO users (Email, PasswordHash, Role, Firstname, Lastname, IsActive) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $role, $firstname, $lastname]);
            $newUserId = (int)$pdo->lastInsertId();
            log_activity($pdo, 'Staff User Created', "Created {$role} account #{$newUserId} for {$firstname} {$lastname} ({$email}).");
            $_SESSION['flash_success'] = ucfirst($role) . ' account created successfully.';
        } elseif ($action === 'toggle_user') {
            $userId = (int)($_POST['user_id'] ?? 0);
            if ($userId <= 0 || $userId === (int)$_SESSION['user_id']) {
                throw new RuntimeException('You cannot deactivate your own account.');
            }

            $stmt = $pdo->prepare("SELECT UserID, Firstname, Lastname, Email, Role, IsActive FROM users WHERE UserID = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                throw new RuntimeException('Staff account not found.');
            }

            $newStatus = (int)$user['IsActive'] === 1 ? 0 : 1;
            if ($newStatus === 0 && $user['Role'] === 'admin') {
                $activeAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE Role = 'admin' AND IsActive = 1")->fetchColumn();
                if ($activeAdminCount <= 1) {
                    throw new RuntimeException('The last active administrator cannot be deactivated.');
                }
            }

            $stmt = $pdo->prepare("UPDATE users SET IsActive = ? WHERE UserID = ?");
            $stmt->execute([$newStatus, $userId]);
            $actionName = $newStatus === 1 ? 'Staff User Reactivated' : 'Staff User Deactivated';
            log_activity($pdo, $actionName, sprintf('Staff account #%d (%s %s, %s) %s.', $userId, $user['Firstname'], $user['Lastname'], $user['Email'], $newStatus ? 'reactivated' : 'deactivated'));
            $_SESSION['flash_success'] = 'Staff account ' . ($newStatus ? 'reactivated' : 'deactivated') . '.';
        } else {
            throw new RuntimeException('Unknown user-management action.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e instanceof PDOException
            ? 'Unable to save the change. Verify the account details and try again.'
            : $e->getMessage();
    }

    header('Location: manage_users.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$searchPattern = '%' . $search . '%';
$userStmt = $pdo->prepare("SELECT UserID, Firstname, Lastname, Email, Role, IsActive, CreatedAt FROM users WHERE Firstname LIKE ? OR Lastname LIKE ? OR Email LIKE ? ORDER BY Role, Firstname, Lastname");
$userStmt->execute([$searchPattern, $searchPattern, $searchPattern]);
$staffUsers = $userStmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Administration</span>
        <h1>Staff User Management</h1>
        <p>Create and manage administrator and librarian access.</p>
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
                <a href="admin.php"><i class="fa-solid fa-book"></i> Books</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a class="active" href="manage_users.php"><i class="fa-solid fa-user-gear"></i> Staff Users</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <a href="activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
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

            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">New Staff Account</span>
                        <h2>Add Administrator or Librarian</h2>
                    </div>
                </div>
                <form class="admin-form" method="POST" action="manage_users.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="create_user">
                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="firstname">First name</label>
                            <input id="firstname" name="firstname" maxlength="80" required>
                        </div>
                        <div class="form-group">
                            <label for="lastname">Last name</label>
                            <input id="lastname" name="lastname" maxlength="80" required>
                        </div>
                    </div>
                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" maxlength="120" required>
                        </div>
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select id="role" name="role" required>
                                <option value="librarian">Librarian</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="password">Temporary password</label>
                            <input type="password" id="password" name="password" minlength="10" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="admin-form-actions">
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-user-plus"></i> Create Staff Account</button>
                    </div>
                </form>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Staff Accounts</span>
                        <h2>Staff Users (<?= count($staffUsers) ?>)</h2>
                    </div>
                </div>
                <form class="report-filter" method="GET" action="manage_users.php">
                    <label>Search staff<input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Name or email"></label>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                    <?php if ($search !== ''): ?><a class="btn btn-outline btn-sm" href="manage_users.php">Clear</a><?php endif; ?>
                </form>
                <div class="table-responsive">
                    <table class="admin-table staff-users-table">
                        <thead><tr><th>Staff Member</th><th>Contact</th><th>Access</th><th>Manage</th></tr></thead>
                        <tbody>
                        <?php if (!$staffUsers): ?>
                            <tr><td colspan="4">No staff accounts match this search.</td></tr>
                        <?php else: foreach ($staffUsers as $user): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($user['Firstname'] . ' ' . $user['Lastname']) ?></strong><br>
                                    <small>Staff ID <?= (int)$user['UserID'] ?> · Joined <?= htmlspecialchars(date('M d, Y', strtotime($user['CreatedAt']))) ?></small>
                                </td>
                                <td><a href="mailto:<?= htmlspecialchars($user['Email']) ?>"><?= htmlspecialchars($user['Email']) ?></a></td>
                                <td>
                                    <span class="staff-role-badge"><?= htmlspecialchars(ucfirst($user['Role'])) ?></span><br>
                                    <span class="status <?= (int)$user['IsActive'] === 1 ? 'status-active' : 'status-neutral' ?>"><?= (int)$user['IsActive'] === 1 ? 'Active' : 'Inactive' ?></span>
                                </td>
                                <td>
                                    <div class="admin-staff-actions">
                                        <a class="btn btn-sm btn-outline" href="edit_staff_user.php?id=<?= (int)$user['UserID'] ?>"><i class="fa-solid fa-pen"></i> Edit Details</a>
                                        <?php if ((int)$user['UserID'] !== (int)$_SESSION['user_id']): ?>
                                            <form method="POST" action="manage_users.php" class="staff-action-form">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="toggle_user">
                                                <input type="hidden" name="user_id" value="<?= (int)$user['UserID'] ?>">
                                                <button class="btn btn-sm <?= (int)$user['IsActive'] === 1 ? 'btn-outline' : 'btn-primary' ?>" type="submit"><?= (int)$user['IsActive'] === 1 ? 'Deactivate' : 'Reactivate' ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
