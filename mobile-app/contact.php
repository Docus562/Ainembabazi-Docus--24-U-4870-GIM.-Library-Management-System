<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];
$success = '';
$replyMessage = '';
$lookupEmail = trim($_GET['email'] ?? '');

if ($lookupEmail !== '') {
    $lookupStmt = $pdo->prepare("SELECT Name, Email, Subject, Message, ReplyMessage, RepliedAt, Status
        FROM ContactMessages
        WHERE Email = ? AND ReplyMessage IS NOT NULL AND ReplyMessage <> ''
        ORDER BY RepliedAt DESC
        LIMIT 1");
    $lookupStmt->execute([$lookupEmail]);
    $replyMessageRow = $lookupStmt->fetch();

    if ($replyMessageRow) {
        $replyMessage = $replyMessageRow['ReplyMessage'];
        $success = 'A reply was found for your email address.';
    } else {
        $errors['lookup'] = 'No reply was found for that email address.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors['general'] = $csrfError->getMessage();
    }
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Full name is required.';
    }

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($subject === '') {
        $errors['subject'] = 'Subject is required.';
    }

    if ($message === '') {
        $errors['message'] = 'Message is required.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO ContactMessages (Name, Email, Subject, Message, Status, IPAddress, UserAgent)
                VALUES (?, ?, ?, ?, 'new', ?, ?)");

            $stmt->execute([
                $name,
                $email,
                $subject,
                $message,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);

            $messageId = (int)$pdo->lastInsertId();
            log_activity($pdo, 'Contact Message Sent', 'Contact message #' . $messageId . ' submitted: ' . $subject, [
                'name' => $name . ' (' . $email . ')',
                'role' => 'visitor',
            ]);

            $success = 'Your message has been sent successfully. Our team will contact you soon.';

            $_SESSION['flash_success'] = $success;

            $name = '';
            $email = '';
            $subject = '';
            $message = '';
        } catch (PDOException $e) {
            $errors['general'] = 'Unable to send your message. Please try again later.';
        }
    }
}

require_once 'includes/header.php';
?>

<section class="page-hero contact-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Contact Us</span>
        <h1>We’d love to hear from you</h1>
        <p>Need help borrowing a book, joining the library, or planning a reading activity?</p>
    </div>
</section>

<section class="contact-section">
    <div class="container contact-grid">
        <div class="contact-info reveal">
            <span class="section-tag">Library Support</span>
            <h2>Visit or speak with our team</h2>
            <p>
                Our library team is always ready to help members access books,
                manage accounts, and discover resources for study and reading.
            </p>

            <div class="contact-list">
                <div class="contact-row">
                    <i class="fa-solid fa-location-dot"></i>
                    <div>
                        <span class="contact-label">Address</span>
                        <span class="contact-value">Main Campus Library, Kampala, Uganda</span>
                    </div>
                </div>
                <div class="contact-row">
                    <i class="fa-solid fa-phone"></i>
                    <div>
                        <span class="contact-label">Phone</span>
                        <span class="contact-value">0789215421</span>
                    </div>
                </div>
                <div class="contact-row">
                    <i class="fa-solid fa-envelope"></i>
                    <div>
                        <span class="contact-label">Email</span>
                        <span class="contact-value">info@libratrack.com</span>
                    </div>
                </div>
                <div class="contact-row">
                    <i class="fa-regular fa-clock"></i>
                    <div>
                        <span class="contact-label">Opening Hours</span>
                        <span class="contact-value">Mon – Sat: 8:00 AM – 9:00 PM</span>
                    </div>
                </div>
            </div>

            <div class="contact-social">
                
            </div>
        </div>

        <div class="contact-form-wrap reveal">
            <div class="contact-form-card">
                <div class="contact-form-head">
                    <h3>Send a Message</h3>
                    <span><i class="fa-solid fa-paper-plane"></i></span>
                </div>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?= htmlspecialchars($errors['general']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors['lookup'])): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?= htmlspecialchars($errors['lookup']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="reply-lookup">
                    <form class="reply-lookup-form" action="contact.php" method="GET">
                        <div class="form-group lookup-row">
                            <label for="lookup_email">View your reply by email</label>
                            <div class="lookup-inline">
                                <input type="email" id="lookup_email" name="email" value="<?= htmlspecialchars($lookupEmail) ?>" placeholder="Enter email used to send message">
                                <button type="submit" class="btn btn-outline">
                                    <i class="fa-solid fa-magnifying-glass"></i> View Reply
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php if ($replyMessage !== ''): ?>
                    <div class="reply-view-panel">
                        <h3>Library Reply</h3>
                        <p><?= htmlspecialchars($replyMessage) ?></p>
                    </div>
                <?php endif; ?>

                <form class="contact-form" action="contact.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name ?? '') ?>" placeholder="Your name">
                            <?php if (!empty($errors['name'])): ?><small class="err"><?= htmlspecialchars($errors['name']) ?></small><?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" placeholder="you@example.com">
                            <?php if (!empty($errors['email'])): ?><small class="err"><?= htmlspecialchars($errors['email']) ?></small><?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" value="<?= htmlspecialchars($subject ?? '') ?>" placeholder="How can we help?">
                            <?php if (!empty($errors['subject'])): ?><small class="err"><?= htmlspecialchars($errors['subject']) ?></small><?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" rows="5" placeholder="Write your message here..."><?= htmlspecialchars($message ?? '') ?></textarea>
                            <?php if (!empty($errors['message'])): ?><small class="err"><?= htmlspecialchars($errors['message']) ?></small><?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fa-solid fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="map-section">
    <div class="container">
        <div class="map-card reveal">
            <iframe
                src="https://www.google.com/maps?q=kampala%20uganda&output=embed"
                width="100%"
                height="360"
                style="border:0; border-radius:18px;"
                allowfullscreen=""
                loading="lazy">
            </iframe>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
