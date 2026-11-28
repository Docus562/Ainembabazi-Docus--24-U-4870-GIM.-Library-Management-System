<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['member_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$old = [
    'firstname'=>'','lastname'=>'','email'=>'','phone'=>'',
    'gender'=>'','address'=>''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors['general'] = $csrfError->getMessage();
    }

    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $phone     = trim($_POST['phone']     ?? '');
    $gender    = trim($_POST['gender']    ?? '');
    $address   = trim($_POST['address']   ?? '');
    $password  = $_POST['password']         ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    $old = compact('firstname','lastname','email','phone','gender','address');

    // ---- Validation ----
    if ($firstname === '')                 $errors['firstname'] = 'First name is required.';
    elseif (strlen($firstname) < 2)        $errors['firstname'] = 'First name must be at least 2 characters.';
    elseif (strlen($firstname) > 80)       $errors['firstname'] = 'First name is too long.';

    if ($lastname === '')                  $errors['lastname']  = 'Last name is required.';
    elseif (strlen($lastname) < 2)         $errors['lastname']  = 'Last name must be at least 2 characters.';
    elseif (strlen($lastname) > 80)        $errors['lastname']  = 'Last name is too long.';

    if ($email === '')                     $errors['email'] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
                                           $errors['email'] = 'Please enter a valid email address.';
    elseif (strtolower(substr(strrchr($email, '@'), 1)) !== 'gmail.com')
                                           $errors['email'] = 'Please use a Gmail address ending in @gmail.com.';
    elseif (strlen($email) > 120)          $errors['email'] = 'Email is too long.';

    if ($phone === '')
        $errors['phone'] = 'Phone number is required.';
    elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone))
        $errors['phone'] = 'Please enter a valid phone number.';

    if ($gender !== '' && !in_array($gender, ['Male','Female','Other']))
        $errors['gender'] = 'Invalid gender selection.';

    if ($address === '')
        $errors['address'] = 'Address is required.';
    elseif (strlen($address) > 255)
        $errors['address'] = 'Address is too long (max 255).';

    if ($password === '')                  $errors['password'] = 'Password is required.';
    elseif (strlen($password) < 6)         $errors['password'] = 'Password must be at least 6 characters.';
    elseif (!preg_match('/[A-Za-z]/', $password))
                                           $errors['password'] = 'Must contain at least one letter.';
    elseif (!preg_match('/[0-9]/', $password))
                                           $errors['password'] = 'Must contain at least one number.';

    if ($confirm === '')                   $errors['confirm_password'] = 'Please confirm your password.';
    elseif ($password !== $confirm)        $errors['confirm_password'] = 'Passwords do not match.';
    if (empty($_POST['terms']))             $errors['terms'] = 'You must agree to the Terms of Service and Privacy Policy.';

    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT 1 FROM members WHERE Email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) $errors['email'] = 'This email is already registered.';
    }

    // ---- Insert ----
    if (empty($errors)) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO members
                    (Firstname, Lastname, Gender, Address, ContactNumber, Email, PasswordHash)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $firstname,
                $lastname,
                $gender  !== '' ? $gender  : null,
                $address !== '' ? $address : null,
                $phone   !== '' ? $phone   : null,
                $email,
                $hash,
            ]);

            log_activity($pdo, 'Member Registered', 'New member account created.', [
                'member_id' => (int)$pdo->lastInsertId(),
                'name' => $firstname . ' ' . $lastname,
                'role' => 'member',
            ]);

            $_SESSION['flash_success'] = 'Account created successfully! Please log in.';
            header('Location: login.php');
            exit;

        } catch (PDOException $e) {
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<section class="auth-page">
    <div class="auth-container">

        <!-- LEFT: Promo panel -->
        <aside class="auth-side">
            <div class="auth-side-content">
                <span class="auth-tag"><i class="fa-solid fa-book-open-reader"></i> LibraTrack</span>
                <h2>Join thousands of readers today</h2>
                <p>Create your free account and unlock access to the entire library catalog.</p>

                <ul class="auth-benefits">
                    <li><i class="fa-solid fa-circle-check"></i> Free lifetime membership</li>
                    <li><i class="fa-solid fa-circle-check"></i> Borrow up to 3 books at once</li>
                    <li><i class="fa-solid fa-circle-check"></i> Reserve titles online</li>
                    <li><i class="fa-solid fa-circle-check"></i> Track your reading history</li>
                    <li><i class="fa-solid fa-circle-check"></i> Write reviews &amp; rate books</li>
                </ul>

                <div class="auth-side-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    Your information is encrypted and safe with us.
                </div>
            </div>
        </aside>

        <!-- RIGHT: Form -->
        <div class="auth-form-panel">
            <div class="auth-header">
                <h1>Create Account</h1>
                <p>Fill in the form below to become a member.</p>
            </div>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errors['general']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    Please fix the highlighted fields below.
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <!-- ===== SECTION 1: Personal Info ===== -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <span class="step">1</span> Personal Information
                    </h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstname">First Name <span class="req">*</span></label>
                            <input type="text" id="firstname" name="firstname"
                                   value="<?= htmlspecialchars($old['firstname']) ?>"
                                   placeholder="e.g. John"
                                   maxlength="80" required>
                            <?php if (!empty($errors['firstname'])): ?>
                                <small class="err"><?= htmlspecialchars($errors['firstname']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="lastname">Last Name <span class="req">*</span></label>
                            <input type="text" id="lastname" name="lastname"
                                   value="<?= htmlspecialchars($old['lastname']) ?>"
                                   placeholder="e.g. Doe"
                                   maxlength="80" required>
                            <?php if (!empty($errors['lastname'])): ?>
                                <small class="err"><?= htmlspecialchars($errors['lastname']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender">
                                <option value="">Select gender...</option>
                                <option value="Male"   <?= $old['gender']==='Male'?'selected':'' ?>>Male</option>
                                <option value="Female" <?= $old['gender']==='Female'?'selected':'' ?>>Female</option>
                                <option value="Other"  <?= $old['gender']==='Other'?'selected':'' ?>>Other</option>
                            </select>
                            <?php if (!empty($errors['gender'])): ?>
                                <small class="err"><?= htmlspecialchars($errors['gender']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ===== SECTION 2: Contact ===== -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <span class="step">2</span> Contact Details
                    </h3>

                    <div class="form-group">
                        <label for="email">Email Address <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" id="email" name="email"
                                   value="<?= htmlspecialchars($old['email']) ?>"
                                   placeholder="you@gmail.com"
                                   maxlength="120" required>
                        </div>
                        <small class="hint">Use a Gmail address ending in @gmail.com. You'll use it to log in.</small>
                        <?php if (!empty($errors['email'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['email']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                            <label for="phone">Phone Number <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-phone"></i>
                            <input type="text" id="phone" name="phone"
                                   value="<?= htmlspecialchars($old['phone']) ?>"
                                   placeholder="0789215421"
                                   maxlength="30" required>
                        </div>
                        <?php if (!empty($errors['phone'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['phone']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="address">Address <span class="req">*</span></label>
                        <div class="input-icon input-textarea">
                            <i class="fa-solid fa-location-dot"></i>
                            <textarea id="address" name="address" rows="2" required
                                      placeholder="e.g. 12 Kampala Road, Kampala, Uganda"
                                      maxlength="255"><?= htmlspecialchars($old['address']) ?></textarea>
                        </div>
                        <?php if (!empty($errors['address'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['address']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ===== SECTION 3: Security ===== -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <span class="step">3</span> Account Security
                    </h3>

                    <div class="form-group">
                        <label for="password">Password <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password"
                                   placeholder="At least 6 chars, 1 letter &amp; 1 number" required>
                            <button type="button" class="toggle-pass" data-target="password" aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength" id="strengthBar">
                            <span></span><span></span><span></span>
                        </div>
                        <small class="hint">Min 6 characters, must include a letter and a number.</small>
                        <?php if (!empty($errors['password'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['password']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="req">*</span></label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password"
                                   placeholder="Re-enter your password" required>
                            <button type="button" class="toggle-pass" data-target="confirm_password" aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <?php if (!empty($errors['confirm_password'])): ?>
                            <small class="err"><?= htmlspecialchars($errors['confirm_password']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Terms + Submit -->
                <div class="form-group checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the <a href="policies.php?page=terms">Terms of Service</a> and <a href="policies.php?page=privacy">Privacy Policy</a>.</span>
                    </label>
                    <?php if (!empty($errors['terms'])): ?><small class="err"><?= htmlspecialchars($errors['terms']) ?></small><?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <i class="fa-solid fa-user-plus"></i> Create My Account
                </button>

                <p class="auth-footer-text">
                    Already have an account? <a href="login.php">Log in</a>
                </p>
            </form>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>