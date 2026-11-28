<?php
require_once __DIR__ . '/config/db.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This worker must be run from the command line.\n");
}

$from = getenv('LIBRARY_MAIL_FROM') ?: '';
if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Set LIBRARY_MAIL_FROM to a valid sender address before running the email worker.\n");
    exit(1);
}

$pdo->exec("UPDATE email_queue SET Status = 'queued' WHERE Status = 'sending' AND CreatedAt < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
$stmt = $pdo->query("
    SELECT EmailID, Recipient, Subject, Message, Attempts
    FROM email_queue
    WHERE Status = 'queued' OR (Status = 'failed' AND Attempts < 5)
    ORDER BY CreatedAt ASC, EmailID ASC
    LIMIT 100
");
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
$sent = 0;
$failed = 0;

foreach ($jobs as $job) {
    $claim = $pdo->prepare("
        UPDATE email_queue SET Status = 'sending'
        WHERE EmailID = ? AND (Status = 'queued' OR (Status = 'failed' AND Attempts < 5))
    ");
    $claim->execute([(int)$job['EmailID']]);
    if ($claim->rowCount() !== 1) {
        continue;
    }

    $headers = "From: LibraTrack <{$from}>\r\nContent-Type: text/plain; charset=UTF-8";
    $deliveryError = null;
    set_error_handler(static function (int $severity, string $message): bool {
        throw new ErrorException($message, 0, $severity);
    });
    try {
        $wasSent = mail($job['Recipient'], $job['Subject'], $job['Message'], $headers);
        if (!$wasSent) {
            $deliveryError = 'PHP mail() returned false.';
        }
    } catch (Throwable $error) {
        $wasSent = false;
        $deliveryError = $error->getMessage();
    } finally {
        restore_error_handler();
    }

    if ($wasSent) {
        $update = $pdo->prepare("UPDATE email_queue SET Status = 'sent', Attempts = Attempts + 1, SentAt = NOW(), LastError = NULL WHERE EmailID = ?");
        $update->execute([(int)$job['EmailID']]);
        log_activity(
            $pdo,
            'Queued Email Delivered',
            'Email queue item #' . (int)$job['EmailID'] . ' delivered successfully.',
            ['name' => 'System', 'role' => 'system']
        );
        $sent++;
    } else {
        $update = $pdo->prepare("
            UPDATE email_queue
            SET Attempts = Attempts + 1,
                Status = IF(Attempts + 1 >= 5, 'failed', 'queued'),
                LastError = ?
            WHERE EmailID = ?
        ");
        $update->execute([substr((string)$deliveryError, 0, 500), (int)$job['EmailID']]);
        log_activity(
            $pdo,
            'Queued Email Delivery Failed',
            'Email queue item #' . (int)$job['EmailID'] . ' failed on attempt ' . ((int)$job['Attempts'] + 1) . '.',
            ['name' => 'System', 'role' => 'system']
        );
        error_log('LibraTrack email delivery failed for queue item #' . (int)$job['EmailID'] . ': ' . $deliveryError);
        $failed++;
    }
}

echo "Email queue processed. Sent: {$sent}; failed this run: {$failed}.\n";
