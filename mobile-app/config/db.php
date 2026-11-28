<?php
$host     = 'localhost';
$dbname   = 'librarysystem';
$user     = 'root';           // default XAMPP/WAMP user
$password = '';               // default XAMPP/WAMP password (empty)

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        ActivityID INT AUTO_INCREMENT PRIMARY KEY,
        UserID INT NULL,
        MemberID INT NULL,
        ActorName VARCHAR(160) NOT NULL,
        ActorRole VARCHAR(30) NOT NULL,
        ActionName VARCHAR(100) NOT NULL,
        Details VARCHAR(500) NULL,
        IPAddress VARCHAR(45) NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_activity_created (CreatedAt),
        INDEX idx_activity_actor (UserID, MemberID)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $memberActiveColumn = $pdo->query("SHOW COLUMNS FROM members LIKE 'IsActive'")->fetch(PDO::FETCH_ASSOC);
    if (!$memberActiveColumn) {
        $pdo->exec("ALTER TABLE members ADD COLUMN IsActive TINYINT(1) NOT NULL DEFAULT 1");
    }

    function log_activity(PDO $pdo, string $action, string $details = '', ?array $actor = null): void
    {
        $actor = $actor ?? [];
        $actorRole = $actor['role'] ?? $_SESSION['role'] ?? (PHP_SAPI === 'cli' ? 'system' : 'guest');
        $actorName = $actor['name'] ?? trim(($_SESSION['firstname'] ?? '') . ' ' . ($_SESSION['lastname'] ?? ''));
        $actorName = $actorName !== '' ? $actorName : ($actorRole === 'system' ? 'System' : 'Guest');
        $userId = $actor['user_id'] ?? $_SESSION['user_id'] ?? null;
        $memberId = $actor['member_id'] ?? $_SESSION['member_id'] ?? null;

        $stmt = $pdo->prepare("INSERT INTO activity_logs
            (UserID, MemberID, ActorName, ActorRole, ActionName, Details, IPAddress)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId !== null ? (int)$userId : null,
            $memberId !== null ? (int)$memberId : null,
            substr($actorName, 0, 160),
            $actorRole,
            $action,
            $details !== '' ? substr($details, 0, 500) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    function require_active_member(PDO $pdo): int
    {
        $memberId = (int)($_SESSION['member_id'] ?? 0);
        if ($memberId <= 0) {
            $_SESSION['flash_error'] = 'Please log in to access your member account.';
            header('Location: login.php');
            exit;
        }

        $stmt = $pdo->prepare("SELECT IsActive FROM members WHERE MemberID = ?");
        $stmt->execute([$memberId]);
        if ((int)$stmt->fetchColumn() !== 1) {
            log_activity($pdo, 'Deactivated Member Access Blocked', 'A deactivated member session attempted to access a protected page.');
            unset($_SESSION['member_id'], $_SESSION['firstname'], $_SESSION['lastname'], $_SESSION['email']);
            $_SESSION['flash_error'] = 'Your membership is inactive. Contact a librarian for assistance.';
            header('Location: login.php');
            exit;
        }

        return $memberId;
    }

    function add_notification(PDO $pdo, array $data): bool
    {
        $allowedTypes = ['due_soon', 'overdue', 'reservation_ready', 'system'];
        $type = $data['type'] ?? 'system';
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'system';
        }

        $title = trim((string)($data['title'] ?? 'Library Notice'));
        $message = trim((string)($data['message'] ?? 'New library update.'));
        $memberId = $data['member_id'] ?? null;
        $userId = $data['user_id'] ?? null;
        $bookId = $data['book_id'] ?? null;
        $expiresAt = $data['expires_at'] ?? null;

        $stmt = $pdo->prepare("
            INSERT INTO notifications
            (MemberID, UserID, RelatedBookID, Type, Title, Message, Status, ExpiresAt)
            VALUES (?, ?, ?, ?, ?, ?, 'unread', ?)
        ");

        $saved = $stmt->execute([
            $memberId !== null ? (int)$memberId : null,
            $userId !== null ? (int)$userId : null,
            $bookId !== null ? (int)$bookId : null,
            $type,
            $title !== '' ? substr($title, 0, 120) : 'Library Notice',
            $message !== '' ? substr($message, 0, 255) : 'New library update.',
            $expiresAt,
        ]);

        if ($saved) {
            $recipient = null;
            if ($memberId !== null) {
                $recipientStmt = $pdo->prepare('SELECT Email FROM members WHERE MemberID = ?');
                $recipientStmt->execute([(int)$memberId]);
                $recipient = $recipientStmt->fetchColumn();
            } elseif ($userId !== null) {
                $recipientStmt = $pdo->prepare('SELECT Email FROM users WHERE UserID = ?');
                $recipientStmt->execute([(int)$userId]);
                $recipient = $recipientStmt->fetchColumn();
            }

            if (is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                queue_library_email(
                    $pdo,
                    $recipient,
                    $title !== '' ? $title : 'Library Notice',
                    $message !== '' ? $message : 'New library update.'
                );
            }
        }

        return $saved;
    }

    function queue_library_email(PDO $pdo, string $recipient, string $subject, string $message): void
    {
        $stmt = $pdo->prepare("
            INSERT INTO email_queue (Recipient, Subject, Message)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $recipient,
            substr($subject, 0, 180),
            substr($message, 0, 10000),
        ]);
    }

    function member_overdue_borrowing_block_message(PDO $pdo, int $memberId): ?string
    {
        if ($memberId <= 0) {
            throw new InvalidArgumentException('A valid member ID is required.');
        }

        $stmt = $pdo->prepare("
            SELECT b.Title, DATEDIFF(CURDATE(), td.DueDate) AS DaysOverdue
            FROM booktransactions bt
            JOIN transactiondetails td ON td.TransactionID = bt.TransactionID
            JOIN books b ON b.BookID = bt.BookID
            WHERE bt.MemberID = ?
              AND bt.TransactionType = 'Check Out'
              AND bt.Status IN ('Active', 'Overdue')
              AND td.ReturnDate IS NULL
              AND td.DueDate < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY td.DueDate ASC, bt.TransactionID ASC
            LIMIT 1
        ");
        $stmt->execute([$memberId]);
        $overdueLoan = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$overdueLoan) {
            return null;
        }

        return sprintf(
            'New borrowing and reservations are blocked because "%s" is %d days overdue. Return it and contact a librarian to restore borrowing access.',
            $overdueLoan['Title'],
            (int)$overdueLoan['DaysOverdue']
        );
    }

    function member_borrowing_restriction_message(PDO $pdo, int $memberId): ?string
    {
        if ($memberId <= 0) {
            throw new InvalidArgumentException('A valid member ID is required.');
        }

        $overdueBlockMessage = member_overdue_borrowing_block_message($pdo, $memberId);
        if ($overdueBlockMessage !== null) {
            return $overdueBlockMessage;
        }

        $stmt = $pdo->prepare("
            SELECT DATE_ADD(MAX(CreatedAt), INTERVAL 6 MONTH)
            FROM fines
            WHERE MemberID = ?
              AND CreatedAt > DATE_SUB(NOW(), INTERVAL 6 MONTH)
        ");
        $stmt->execute([$memberId]);
        $restrictionEndsAt = $stmt->fetchColumn();

        if (!is_string($restrictionEndsAt) || $restrictionEndsAt === '') {
            return null;
        }

        return 'Borrowing is suspended until ' . date('M d, Y', strtotime($restrictionEndsAt))
            . ' because a fine was issued within the last six months.';
    }

    function member_open_borrowing_message(PDO $pdo, int $memberId, int $excludeTransactionId = 0): ?string
    {
        if ($memberId <= 0) {
            throw new InvalidArgumentException('A valid member ID is required.');
        }

        $memberLock = $pdo->prepare('SELECT MemberID FROM members WHERE MemberID = ? FOR UPDATE');
        $memberLock->execute([$memberId]);
        if (!$memberLock->fetchColumn()) {
            throw new RuntimeException('The selected member was not found.');
        }

        $sql = "SELECT TransactionID FROM booktransactions
            WHERE MemberID = ? AND TransactionType IN ('Check Out', 'Borrow')
                  AND Status IN ('Pending', 'Active', 'Overdue')";
        $parameters = [$memberId];
        if ($excludeTransactionId > 0) {
            $sql .= ' AND TransactionID <> ?';
            $parameters[] = $excludeTransactionId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($parameters);
        if ($stmt->fetchColumn()) {
            return 'You already have a book checked out or a borrow request awaiting approval. Return it before borrowing another book.';
        }

        return null;
    }

    function csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('A session must be active before generating a CSRF token.');
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    function require_valid_csrf_token(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('A session must be active before validating a CSRF token.');
        }

        $submitted = $_POST['csrf_token'] ?? '';
        $expected = $_SESSION['csrf_token'] ?? '';
        if (!is_string($submitted) || !is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
            http_response_code(403);
            throw new RuntimeException('Your session expired or this request could not be verified. Refresh the page and try again.');
        }
    }

    function count_unread_notifications(PDO $pdo, ?int $memberId = null, ?int $userId = null): int
    {
        if ($memberId === null && $userId === null) {
            return 0;
        }

        $clauses = ['Status = ?'];
        $params = ['unread'];

        if ($memberId !== null) {
            $clauses[] = '((MemberID = ? AND UserID IS NULL) OR (MemberID IS NULL AND UserID IS NULL))';
            $params[] = (int)$memberId;
        }

        if ($userId !== null) {
            $clauses[] = '((UserID = ? AND MemberID IS NULL) OR (UserID IS NULL AND MemberID IS NULL))';
            $params[] = (int)$userId;
        }

        $sql = 'SELECT COUNT(*) FROM notifications WHERE ' . implode(' AND ', $clauses);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    function mark_notifications_read(PDO $pdo, ?int $memberId = null, ?int $userId = null, ?array $ids = null): void
    {
        if ($memberId === null && $userId === null) {
            return;
        }

        $sql = 'UPDATE notifications SET Status = ?, ReadAt = NOW()';
        $params = ['read'];

        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $clauses = ['NotificationID IN (' . $placeholders . ')'];
            foreach ($ids as $id) {
                $params[] = (int)$id;
            }
            if ($memberId !== null) {
                $clauses[] = '((MemberID = ? AND UserID IS NULL) OR (MemberID IS NULL AND UserID IS NULL))';
                $params[] = (int)$memberId;
            }
            if ($userId !== null) {
                $clauses[] = '((UserID = ? AND MemberID IS NULL) OR (UserID IS NULL AND MemberID IS NULL))';
                $params[] = (int)$userId;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        } else {
            $clauses = [];
            if ($memberId !== null) {
                $clauses[] = '((MemberID = ? AND UserID IS NULL) OR (MemberID IS NULL AND UserID IS NULL))';
                $params[] = (int)$memberId;
            }
            if ($userId !== null) {
                $clauses[] = '((UserID = ? AND MemberID IS NULL) OR (UserID IS NULL AND MemberID IS NULL))';
                $params[] = (int)$userId;
            }
            if (!empty($clauses)) {
                $sql .= ' WHERE ' . implode(' OR ', $clauses);
            }
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>