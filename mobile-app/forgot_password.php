<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['member_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$email = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors['email'] = $csrfError->getMessage();
    }
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT MemberID, Firstname, Lastname FROM members WHERE Email = ? LIMIT 1");
        $stmt->execute([$email]);
        $member = $stmt->fetch();

        if ($member) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $insertReset = $pdo->prepare("
                INSERT INTO password_resets (MemberID, Token, ExpiresAt, Status)
                VALUES (?, ?, ?, 'active')
            ");
            $insertReset->execute([(int)$member['MemberID'], $token, $expiresAt]);

            log_activity($pdo, 'Password Reset Requested', 'Member requested an account recovery link.', [
                'member_id' => (int)$member['MemberID'],
                'name' => trim($member['Firstname'] . ' ' . $member['Lastname']),
                'role' => 'member',
            ]);

            $baseUrl = rtrim(getenv('LIBRARY_BASE_URL') ?: 'http://localhost/Library_system', '/');
            $resetLink = $baseUrl . '/reset_password.php?token=' . urlencode($token);
            queue_library_email(
                $pdo,
                $email,
                'LibraTrack password reset',
                "Hello {$member['Firstname']},\n\nUse the following link to reset your password within one hour:\n{$resetLink}\n\nIf you did not request this, you can ignore this message."
            );
        }
        $message = 'If an account exists for that email, a password-reset link will be sent to its address. Check your inbox.';
    }
}

require_once 'includes/header.php';
?>

<section class="auth-page">
    <div class="auth-container">
        <aside class="auth-side">
            <div class="auth-side-content">
                <span class="auth-tag"><i class="fa-solid fa-book-open-reader"></i> LibraTrack</span>
                <h2>Reset your password</h2>
                <p>Enter the email address linked to your member account and we will guide you through the password recovery process.</p>

                <ul class="auth-benefits">
                    <li><i class="fa-solid fa-circle-check"></i> Secure account recovery</li>
                    <li><i class="fa-solid fa-circle-check"></i> Library membership support</li>
                    <li><i class="fa-solid fa-circle-check"></i> Fast access to your account</li>
                </ul>

                <div class="auth-side-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    Member privacy first
                </div>
            </div>
        </aside>

        <div class="auth-form-panel">
            <div class="auth-header">
                <h1>Forgot Password</h1>
                <p>Recover your library account.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-check-circle"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors['email'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errors['email']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot_password.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <div class="form-section">
                    <h3 class="form-section-title">
                        <span class="step">1</span> Account Recovery
                    </h3>

                    <div class="form-group">
                        <label for="email">Email Address <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" id="email" name="email"
                                   value="<?= htmlspecialchars($email) ?>"
                                   placeholder="you@example.com"
                                   required>
                        </div>
                        <?php if (!empty($errors['email'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['email']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <i class="fa-solid fa-paper-plane"></i> Send Reset Link
                </button>

                <p class="auth-footer-text">
                    Remembered your password? <a href="login.php">Log in</a>
                </p>
            </form>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
