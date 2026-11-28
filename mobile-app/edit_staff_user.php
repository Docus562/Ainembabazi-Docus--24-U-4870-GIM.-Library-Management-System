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
$userId = (int)($_POST['user_id'] ?? $_GET['id'] ?? 0);
if ($userId <= 0) {
    $_SESSION['flash_error'] = 'Select a valid staff account.';
    header('Location: manage_users.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Your session expired. Refresh the page and try again.');
        }

        $firstname = trim($_POST['firstname'] ?? '');
        $lastname = trim($_POST['lastname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newRole = $_POST['role'] ?? '';
        if ($firstname === '' || strlen($firstname) > 80 || $lastname === '' || strlen($lastname) > 80) {
            throw new RuntimeException('Enter valid first and last names (up to 80 characters each).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            throw new RuntimeException('Enter a valid email address (up to 120 characters).');
        }
        if (!in_array($newRole, ['admin', 'librarian'], true)) {
            throw new RuntimeException('Select a valid staff role.');
        }

        $stmt = $pdo->prepare("SELECT UserID, Firstname, Lastname, Email, Role, IsActive FROM users WHERE UserID = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            throw new RuntimeException('Staff account not found.');
        }
        if ($userId === (int)$_SESSION['user_id'] && $newRole !== $user['Role']) {
            throw new RuntimeException('You cannot change your own staff role.');
        }
        if ($user['Role'] === 'admin' && $newRole !== 'admin' && (int)$user['IsActive'] === 1) {
            $activeAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE Role = 'admin' AND IsActive = 1")->fetchColumn();
            if ($activeAdminCount <= 1) {
                throw new RuntimeException('The last active administrator cannot be changed to librarian.');
            }
        }

        $duplicateStmt = $pdo->prepare("SELECT Email FROM users WHERE Email = ? AND UserID <> ? UNION ALL SELECT Email FROM members WHERE Email = ? LIMIT 1");
        $duplicateStmt->execute([$email, $userId, $email]);
        if ($duplicateStmt->fetchColumn()) {
            throw new RuntimeException('That email address is already used by another account.');
        }

        $changedFields = [];
        foreach (['Firstname' => $firstname, 'Lastname' => $lastname, 'Email' => $email, 'Role' => $newRole] as $field => $newValue) {
            if ($user[$field] !== $newValue) {
                $changedFields[] = $field . ' changed';
            }
        }

        if ($changedFields) {
            $stmt = $pdo->prepare("UPDATE users SET Firstname = ?, Lastname = ?, Email = ?, Role = ? WHERE UserID = ?");
            $stmt->execute([$firstname, $lastname, $email, $newRole, $userId]);
            log_activity($pdo, 'Staff Details Updated', sprintf('Staff account #%d (%s) updated: %s.', $userId, $user['Email'], implode(', ', $changedFields)));

            if ($userId === (int)$_SESSION['user_id']) {
                $_SESSION['firstname'] = $firstname;
                $_SESSION['lastname'] = $lastname;
                $_SESSION['email'] = $email;
            }
        }

        $_SESSION['flash_success'] = $changedFields ? 'Staff details updated.' : 'No staff details changed.';
        header('Location: manage_users.php');
        exit;
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e instanceof PDOException
            ? 'Unable to save staff details. Verify the account information and try again.'
            : $e->getMessage();
        header('Location: edit_staff_user.php?id=' . $userId);
        exit;
    }
}

$stmt = $pdo->prepare("SELECT UserID, Firstname, Lastname, Email, Role, IsActive, CreatedAt FROM users WHERE UserID = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    $_SESSION['flash_error'] = 'Staff account not found.';
    header('Location: manage_users.php');
    exit;
}

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Staff Users</span>
        <h1>Edit Staff Details</h1>
        <p>Update this staff account's identity and access role.</p>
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
                        <span class="section-tag">Staff Account #<?= (int)$user['UserID'] ?></span>
                        <h2><?= htmlspecialchars($user['Firstname'] . ' ' . $user['Lastname']) ?></h2>
                    </div>
                    <a href="manage_users.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Staff Users</a>
                </div>

                <form class="admin-form" method="POST" action="edit_staff_user.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="user_id" value="<?= (int)$user['UserID'] ?>">

                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="firstname">First name</label>
                            <input type="text" id="firstname" name="firstname" maxlength="80" value="<?= htmlspecialchars($user['Firstname']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="lastname">Last name</label>
                            <input type="text" id="lastname" name="lastname" maxlength="80" value="<?= htmlspecialchars($user['Lastname']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="email">Email address</label>
                            <input type="email" id="email" name="email" maxlength="120" value="<?= htmlspecialchars($user['Email']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="role">Staff role</label>
                            <?php if ((int)$user['UserID'] === (int)$_SESSION['user_id']): ?>
                                <input type="hidden" name="role" value="<?= htmlspecialchars($user['Role']) ?>">
                                <select id="role" disabled>
                                    <option><?= $user['Role'] === 'admin' ? 'Administrator' : 'Librarian' ?> (current account)</option>
                                </select>
                                <small class="admin-book-meta">You cannot change your own role.</small>
                            <?php else: ?>
                                <select id="role" name="role" required>
                                    <option value="librarian" <?= $user['Role'] === 'librarian' ? 'selected' : '' ?>>Librarian</option>
                                    <option value="admin" <?= $user['Role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                </select>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="admin-form-actions">
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Staff Details</button>
                        <a href="manage_users.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </section>

            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Account Status</span>
                        <h2><?= (int)$user['IsActive'] === 1 ? 'Active' : 'Inactive' ?></h2>
                    </div>
                </div>
                <p class="admin-book-meta">Created <?= htmlspecialchars(date('M d, Y', strtotime($user['CreatedAt']))) ?>. Account activation is managed from the Staff Users list.</p>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
