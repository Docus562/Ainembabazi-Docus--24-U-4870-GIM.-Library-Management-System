<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$memberId = require_active_member($pdo);
$errors = [];
$stmt = $pdo->prepare('SELECT Firstname, Lastname, Gender, Address, ContactNumber, Email FROM members WHERE MemberID = ?');
$stmt->execute([$memberId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    http_response_code(404);
    exit('Member account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();

        $firstname = trim($_POST['firstname'] ?? '');
        $lastname = trim($_POST['lastname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $contact = trim($_POST['contact_number'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';

        if ($firstname === '' || mb_strlen($firstname) > 80 || $lastname === '' || mb_strlen($lastname) > 80) {
            throw new RuntimeException('Enter a first and last name (up to 80 characters each).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new RuntimeException('Enter a valid email address (up to 120 characters).');
        }
        if (strtolower(substr(strrchr($email, '@'), 1)) !== 'gmail.com') {
            throw new RuntimeException('Use a Gmail address ending in @gmail.com.');
        }
        if (!in_array($gender, ['', 'Male', 'Female', 'Other'], true)) {
            throw new RuntimeException('Select a valid gender option.');
        }
        if (mb_strlen($address) > 255 || mb_strlen($contact) > 30) {
            throw new RuntimeException('Address or contact number is too long.');
        }

        $passwordHash = null;
        if ($newPassword !== '') {
            if ($currentPassword === '') {
                throw new RuntimeException('Enter your current password before setting a new one.');
            }
            $passwordStmt = $pdo->prepare('SELECT PasswordHash FROM members WHERE MemberID = ?');
            $passwordStmt->execute([$memberId]);
            if (!password_verify($currentPassword, (string)$passwordStmt->fetchColumn())) {
                throw new RuntimeException('Your current password is incorrect.');
            }
            if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
                throw new RuntimeException('New password must be at least 8 characters and include a letter and a number.');
            }
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql = 'UPDATE members SET Firstname = ?, Lastname = ?, Email = ?, Gender = ?, Address = ?, ContactNumber = ?';
        $params = [$firstname, $lastname, $email, $gender !== '' ? $gender : null, $address !== '' ? $address : null, $contact !== '' ? $contact : null];
        if ($passwordHash !== null) {
            $sql .= ', PasswordHash = ?';
            $params[] = $passwordHash;
        }
        $sql .= ' WHERE MemberID = ?';
        $params[] = $memberId;
        $update = $pdo->prepare($sql);
        $update->execute($params);

        $_SESSION['firstname'] = $firstname;
        $_SESSION['lastname'] = $lastname;
        $_SESSION['email'] = $email;
        log_activity($pdo, 'Member Profile Updated', 'Member updated their profile details.');
        $_SESSION['flash_success'] = 'Your profile was updated.';
        header('Location: profile.php');
        exit;
    } catch (PDOException $e) {
        $errors[] = $e->getCode() === '23000'
            ? 'That email address is already used by another account.'
            : 'Unable to save your profile right now. Please try again.';
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }

    $profile = [
        'Firstname' => $firstname ?? $profile['Firstname'],
        'Lastname' => $lastname ?? $profile['Lastname'],
        'Gender' => $gender ?? $profile['Gender'],
        'Address' => $address ?? $profile['Address'],
        'ContactNumber' => $contact ?? $profile['ContactNumber'],
        'Email' => $email ?? $profile['Email'],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Member Account</span>
        <h1>Edit My Profile</h1>
        <p>Keep your contact information current and manage your password securely.</p>
    </div>
</section>
<section class="admin-page">
    <div class="container">
        <main class="admin-content reveal">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <form method="POST" action="profile.php" class="admin-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <div class="form-row">
                    <div class="form-group"><label for="firstname">First name</label><input id="firstname" name="firstname" maxlength="80" required value="<?= htmlspecialchars($profile['Firstname']) ?>"></div>
                    <div class="form-group"><label for="lastname">Last name</label><input id="lastname" name="lastname" maxlength="80" required value="<?= htmlspecialchars($profile['Lastname']) ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="120" required value="<?= htmlspecialchars($profile['Email'] ?? '') ?>"><small class="hint">Use a Gmail address ending in @gmail.com.</small></div>
                    <div class="form-group"><label for="contact_number">Contact number</label><input id="contact_number" name="contact_number" maxlength="30" value="<?= htmlspecialchars($profile['ContactNumber'] ?? '') ?>"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Prefer not to say</option>
                            <?php foreach (['Female', 'Male', 'Other'] as $option): ?>
                                <option value="<?= $option ?>" <?= ($profile['Gender'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label for="address">Address</label><input id="address" name="address" maxlength="255" value="<?= htmlspecialchars($profile['Address'] ?? '') ?>"></div>
                <hr>
                <h2>Change password (optional)</h2>
                <p>Leave these fields blank to keep your current password.</p>
                <div class="form-row">
                    <div class="form-group"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
                    <div class="form-group"><label for="new_password">New password</label><input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8"></div>
                </div>
                <button class="btn btn-primary" type="submit">Save Profile</button>
                <a class="btn btn-outline" href="dashboard.php">Back to Dashboard</a>
            </form>
        </main>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
