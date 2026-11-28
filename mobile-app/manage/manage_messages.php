<?php
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth Guard
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['librarian', 'admin'])) {
    $_SESSION['flash_error'] = 'Unauthorized access.';
    header('Location: ../login.php');
    exit;
}

// Handle Reply Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id'], $_POST['reply_message'])) {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $_SESSION['flash_error'] = $csrfError->getMessage();
        header('Location: manage_messages.php');
        exit;
    }
    $msgId = (int)$_POST['message_id'];
    $reply = trim($_POST['reply_message']);

    if (!empty($reply)) {
        $stmt = $pdo->prepare("
            UPDATE contactmessages 
            SET ReplyMessage = ?, RepliedAt = NOW(), Status = 'replied' 
            WHERE MessageID = ?
        ");
        $stmt->execute([$reply, $msgId]);
        log_activity($pdo, 'Support Reply Sent', 'Replied to contact message #' . $msgId . '.');
        $_SESSION['flash_success'] = 'Reply saved and sent to user.';
    }

    header('Location: manage_messages.php');
    exit;
}

// Fetch Messages
$stmt = $pdo->prepare("SELECT * FROM contactmessages ORDER BY SentAt DESC");
$stmt->execute();
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <h2>Member Inquiries & Support Messages</h2>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div style="padding: 10px; background: #dcfce7; color: #166534; margin-bottom: 15px; border-radius: 4px;">
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <div style="margin-top: 20px;">
        <?php foreach ($messages as $msg): ?>
            <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin-bottom: 15px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <strong><?= htmlspecialchars($msg['Name']) ?> (<?= htmlspecialchars($msg['Email']) ?>)</strong>
                    <span style="font-size: 12px; color: #64748b;"><?= date('M d, Y H:i', strtotime($msg['SentAt'])) ?></span>
                </div>
                <h4 style="margin: 8px 0 5px 0;"><?= htmlspecialchars($msg['Subject']) ?></h4>
                <p style="color: #334155; margin-bottom: 10px;"><?= nl2br(htmlspecialchars($msg['Message'])) ?></p>

                <?php if (!empty($msg['ReplyMessage'])): ?>
                    <div style="background: #f8fafc; padding: 10px; border-left: 3px solid #3b82f6; border-radius: 4px;">
                        <strong style="color: #1d4ed8;">Librarian Reply:</strong>
                        <p style="margin: 5px 0 0 0; color: #334155;"><?= nl2br(htmlspecialchars($msg['ReplyMessage'])) ?></p>
                        <small style="color: #94a3b8;">Replied on: <?= date('M d, Y H:i', strtotime($msg['RepliedAt'])) ?></small>
                    </div>
                <?php else: ?>
                    <form method="POST" style="margin-top: 10px;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="message_id" value="<?= (int)$msg['MessageID'] ?>">
                        <textarea name="reply_message" rows="2" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" placeholder="Type your reply here..." required></textarea>
                        <button type="submit" style="margin-top: 5px; background: #2563eb; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">
                            Send Reply
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>