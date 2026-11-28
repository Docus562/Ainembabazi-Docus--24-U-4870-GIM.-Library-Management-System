<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];
$message = '';
$token = trim($_GET['token'] ?? '');

if ($token === '' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $errors['token'] = 'Invalid password reset link.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors['token'] = $csrfError->getMessage();
    }
    $token = trim($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($token === '') {
        $errors['token'] = 'Invalid password reset link.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password)) {
        $errors['password'] = 'Must contain at least one letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Must contain at least one number.';
    }

    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
                        SELECT pr.MemberID, m.Firstname, m.Lastname
                        FROM password_resets pr
                        JOIN members m ON m.MemberID = pr.MemberID
            WHERE Token = ?
                            AND pr.Status = 'active'
                            AND pr.ExpiresAt >= NOW()
                            AND pr.UsedAt IS NULL
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $reset = $stmt->fetch();

        if (!$reset) {
            $errors['token'] = 'Invalid password reset link.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $memberStmt = $pdo->prepare("UPDATE members SET PasswordHash = ? WHERE MemberID = ?");
            $memberStmt->execute([$hash, (int)$reset['MemberID']]);

            $usedStmt = $pdo->prepare("UPDATE password_resets SET UsedAt = NOW(), Status = 'used' WHERE Token = ?");
            $usedStmt->execute([$token]);

            $pdo->commit();

            log_activity($pdo, 'Password Reset', 'Member password was reset using a valid recovery link.', [
                'member_id' => (int)$reset['MemberID'],
                'name' => trim($reset['Firstname'] . ' ' . $reset['Lastname']),
                'role' => 'member',
            ]);

            $_SESSION['flash_success'] = 'Password updated successfully. Please log in.';
            header('Location: login.php');
            exit;
        }
    }
}

require_once 'includes/header.php';
?>

<section class="auth-page">
    <div class="auth-container">
        <aside class="auth-side">
            <div class="auth-side-content">
                <span class="auth-tag"><i class="fa-solid fa-book-open-reader"></i> LibraTrack</span>
                <h2>Create a new password</h2>
                <p>Choose a new password for your library account.</p>
                <ul class="auth-benefits">
                    <li><i class="fa-solid fa-circle-check"></i> Secure password update</li>
                    <li><i class="fa-solid fa-circle-check"></i> Member privacy protected</li>
                    <li><i class="fa-solid fa-circle-check"></i> Library access restored</li>
                </ul>
                <div class="auth-side-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    Password recovery
                </div>
            </div>
        </aside>

        <div class="auth-form-panel">
            <div class="auth-header">
                <h1>Reset Password</h1>
                <p>Enter your new password below.</p>
            </div>

            <?php if (!empty($errors['token'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errors['token']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors['password'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errors['password']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors['confirm_password'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errors['confirm_password']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="reset_password.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-section">
                    <h3 class="form-section-title">
                        <span class="step">1</span> New Password
                    </h3>

                    <div class="form-group">
                        <label for="password">New Password <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Enter a new password" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter the password" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <i class="fa-solid fa-key"></i> Reset Password
                </button>

                <p class="auth-footer-text">
                    Remembered your password? <a href="login.php">Log in</a>
                </p>
            </form>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
