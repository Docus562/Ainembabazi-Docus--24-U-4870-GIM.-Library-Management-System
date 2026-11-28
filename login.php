<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['member_id'])) {
    header('Location: dashboard.php');
    exit;
}

if (isset($_SESSION['user_id'])) {
    $staffRole = $_SESSION['role'] ?? '';
    if ($staffRole === 'admin') {
        header('Location: admin_dashboard.php');
        exit;
    }
    if ($staffRole === 'librarian') {
        header('Location: librarian_dashboard.php');
        exit;
    }

    unset($_SESSION['user_id'], $_SESSION['role']);
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors['general'] = $csrfError->getMessage();
    }
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        $memberStmt = $pdo->prepare("SELECT MemberID, Firstname, Lastname, Email, PasswordHash, IsActive FROM members WHERE Email = ? LIMIT 1");
        $memberStmt->execute([$email]);
        $member = $memberStmt->fetch();

        if ($member && password_verify($password, $member['PasswordHash'])) {
            if ((int)$member['IsActive'] !== 1) {
                log_activity($pdo, 'Inactive Member Login Blocked', 'Inactive member account attempted to sign in.', [
                    'member_id' => (int)$member['MemberID'],
                    'name' => $member['Firstname'] . ' ' . $member['Lastname'],
                    'role' => 'member',
                ]);
                $errors['general'] = 'This membership is inactive. Please contact the library for assistance.';
            } else {
                session_regenerate_id(true);
                $_SESSION['member_id'] = (int)$member['MemberID'];
                $_SESSION['firstname'] = $member['Firstname'];
                $_SESSION['lastname'] = $member['Lastname'];
                $_SESSION['email'] = $member['Email'];
                $_SESSION['role'] = 'member';

                log_activity($pdo, 'Login', 'Member signed in');

                header('Location: dashboard.php');
                exit;
            }
        }

        if (empty($errors)) {
            $userStmt = $pdo->prepare("SELECT UserID, Firstname, Lastname, Email, PasswordHash, Role, IsActive FROM users WHERE Email = ? LIMIT 1");
            $userStmt->execute([$email]);
            $user = $userStmt->fetch();

            if ($user && (int)$user['IsActive'] === 1 && password_verify($password, $user['PasswordHash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['UserID'];
                $_SESSION['firstname'] = $user['Firstname'];
                $_SESSION['lastname'] = $user['Lastname'];
                $_SESSION['email'] = $user['Email'];
                $_SESSION['role'] = $user['Role'];

                $pdo->prepare("UPDATE users SET LastLoginAt = NOW() WHERE UserID = ?")->execute([(int)$user['UserID']]);
                log_activity($pdo, 'Login', 'Staff user signed in');

                if ($user['Role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                } elseif ($user['Role'] === 'librarian') {
                    header('Location: librarian_dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                log_activity($pdo, 'Login Failed', 'Failed sign-in attempt for ' . $email, [
                    'name' => 'Unverified account (' . $email . ')',
                    'role' => 'unknown',
                ]);
                $errors['general'] = 'Invalid email or password. Please try again.';
            }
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
                <h2>Welcome back to your library</h2>
                <p>Log in to borrow books, reserve titles, manage your reading list, and explore your library account.</p>

                <ul class="auth-benefits">
                    <li><i class="fa-solid fa-circle-check"></i> Access your member dashboard</li>
                    <li><i class="fa-solid fa-circle-check"></i> Borrow and reserve books online</li>
                    <li><i class="fa-solid fa-circle-check"></i> Track reading history</li>
                    <li><i class="fa-solid fa-circle-check"></i> Manage your account securely</li>
                </ul>

                <div class="auth-side-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    Secure member login portal
                </div>
            </div>
        </aside>

        <div class="auth-form-panel">
            <div class="auth-header">
                <h1>Login into your Account</h1>
                <p>Sign in to continue reading.</p>
            </div>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errors['general']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <div class="form-section">
                    <h3 class="form-section-title">
                        <span class="step">1</span> Login Details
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

                    <div class="form-group">
                        <label for="password">Password <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password"
                                   placeholder="Enter your password" required>
                            <button type="button" class="toggle-pass" data-target="password" aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <?php if (!empty($errors['password'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['password']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-extra">
                        

                        <a href="forgot_password.php" class="link-forgot">Forgot password?</a>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <i class="fa-solid fa-right-to-bracket"></i> Login to My Account
                </button>

                <p class="auth-footer-text">
                    New member? <a href="register.php">Create an account</a>
                </p>
            </form>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
