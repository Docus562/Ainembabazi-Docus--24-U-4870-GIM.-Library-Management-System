<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';
$messageId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT MessageID, Name, Email, Subject, Message, Status, ReplyMessage, RepliedAt, SentAt FROM ContactMessages WHERE MessageID = ? LIMIT 1");
$stmt->execute([$messageId]);
$message = $stmt->fetch();

if (!$message) {
    header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php#contactMessages' : 'manage/manage_messages.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors['reply'] = $csrfError->getMessage();
    }
    $reply = trim($_POST['reply_message'] ?? '');

    if ($reply === '') {
        $errors['reply'] = 'A reply message is required.';
    }

    if (empty($errors)) {
        $replyStmt = $pdo->prepare("UPDATE ContactMessages SET ReplyMessage = ?, RepliedAt = NOW(), Status = 'replied' WHERE MessageID = ?");
        $replyStmt->execute([$reply, $messageId]);
        log_activity($pdo, 'Contact Reply Sent', 'Replied to contact message #' . $messageId);

        $success = 'Reply saved successfully.';
        $message['ReplyMessage'] = $reply;
        $message['RepliedAt'] = date('Y-m-d H:i:s');
        $message['Status'] = 'replied';
    }
}

require_once 'includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Admin Reply</span>
        <h1>Reply to Contact Message</h1>
        <p>Send feedback to the message sender.</p>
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
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'librarian_dashboard.php' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a class="active" href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php#contactMessages' : 'manage/manage_messages.php' ?>"><i class="fa-solid fa-envelope"></i> Messages</a>
                <a href="admin.php"><i class="fa-solid fa-book"></i> Books</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="activity_log.php"><i class="fa-solid fa-list-check"></i> Activity Log</a>
                <?php endif; ?>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-content reveal">
            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Message Reply</span>
                        <h2><?= htmlspecialchars($message['Subject']) ?></h2>
                    </div>
                    <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php#contactMessages' : 'manage/manage_messages.php' ?>" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Inbox</a>
                </div>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="admin-reply-view">
                    <div class="admin-reply-card">
                        <div class="detail-meta">
                            <div>
                                <span class="meta-label">Sender</span>
                                <span class="meta-value"><?= htmlspecialchars($message['Name']) ?> (<?= htmlspecialchars($message['Email']) ?>)</span>
                            </div>
                            <div>
                                <span class="meta-label">Status</span>
                                <span class="meta-value"><?= htmlspecialchars($message['Status']) ?></span>
                            </div>
                            <div>
                                <span class="meta-label">Sent</span>
                                <span class="meta-value"><?= htmlspecialchars(date('M d, Y', strtotime($message['SentAt'] ?? date('Y-m-d')))) ?></span>
                            </div>
                        </div>

                        <div class="message-content-box">
                            <h3>Original Message</h3>
                            <p><?= htmlspecialchars($message['Message']) ?></p>
                        </div>

                        <form method="POST" action="admin_reply_contact.php?id=<?= (int)$message['MessageID'] ?>" class="admin-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <div class="form-group">
                                <label for="reply_message">Reply Message <span class="req">*</span></label>
                                <textarea id="reply_message" name="reply_message" rows="7" placeholder="Type reply here..."><?= htmlspecialchars($message['ReplyMessage'] ?? '') ?></textarea>
                                <?php if (!empty($errors['reply'])): ?><small class="err"><?= htmlspecialchars($errors['reply']) ?></small><?php endif; ?>
                            </div>

                            <div class="admin-form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-paper-plane"></i> Send Reply
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
