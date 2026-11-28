<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Authentication & Role Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}
$staffDashboard = ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'librarian_dashboard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Approval actions must be submitted using a staff form.');
}

$transactionId = (int)($_POST['transaction_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($transactionId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    $_SESSION['flash_error'] = 'Invalid request parameters.';
    header('Location: ' . $staffDashboard);
    exit;
}

try {
    require_valid_csrf_token();
    $pdo->beginTransaction();

    // 2. Fetch the target pending transaction
    $stmt = $pdo->prepare("
        SELECT TransactionID, BookID, MemberID, TransactionType, Status
        FROM booktransactions
        WHERE TransactionID = ? AND Status = 'Pending'
        FOR UPDATE
    ");
    $stmt->execute([$transactionId]);
    $request = $stmt->fetch();

    if (!$request) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'This request has already been processed or does not exist.';
        header('Location: ' . $staffDashboard);
        exit;
    }

    $bookId = (int)$request['BookID'];
    $memberId = (int)$request['MemberID'];
    $type = $request['TransactionType'];

    if ($action === 'approve') {
        if ($type === 'Return') {
            // Find and close the active checkout record
            $activeCheckoutStmt = $pdo->prepare("
                SELECT TransactionID 
                FROM booktransactions 
                WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Check Out' AND Status = 'Active'
                ORDER BY TransactionID DESC LIMIT 1
            ");
            $activeCheckoutStmt->execute([$memberId, $bookId]);
            $activeCheckout = $activeCheckoutStmt->fetch();

            if ($activeCheckout) {
                // Close active borrow transaction
                $updateActive = $pdo->prepare("UPDATE booktransactions SET Status = 'Completed' WHERE TransactionID = ?");
                $updateActive->execute([$activeCheckout['TransactionID']]);

                // Update details with return timestamp
                $updateDetails = $pdo->prepare("UPDATE transactiondetails SET ReturnDate = NOW(), Remarks = 'Returned and approved by librarian' WHERE TransactionID = ?");
                $updateDetails->execute([$activeCheckout['TransactionID']]);

                // Restock book count
                $updateBook = $pdo->prepare("UPDATE Books SET AvailableCopies = AvailableCopies + 1 WHERE BookID = ?");
                $updateBook->execute([$bookId]);
            }

            // Mark ALL pending return requests for this member + book as Completed (clears all duplicates)
            $clearPending = $pdo->prepare("
                UPDATE booktransactions 
                SET Status = 'Completed' 
                WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Return' AND Status = 'Pending'
            ");
            $clearPending->execute([$memberId, $bookId]);

            $_SESSION['flash_success'] = 'Return request approved successfully. Book restored to inventory.';

        } elseif ($type === 'Check Out' || $type === 'Borrow') {
            $openBorrowingMessage = member_open_borrowing_message($pdo, $memberId, (int)$request['TransactionID']);
            if ($openBorrowingMessage !== null) {
                throw new DomainException($openBorrowingMessage);
            }

            $restrictionMessage = member_borrowing_restriction_message($pdo, $memberId);
            if ($restrictionMessage !== null) {
                throw new RuntimeException($restrictionMessage);
            }

            // Mark pending borrow as Active
            $clearPending = $pdo->prepare("
                UPDATE booktransactions 
                SET Status = 'Active' 
                WHERE MemberID = ? AND BookID = ? AND TransactionType = ? AND Status = 'Pending'
            ");
            $clearPending->execute([$memberId, $bookId, $type]);

            // Deduct book copy
            $updateBook = $pdo->prepare("UPDATE Books SET AvailableCopies = GREATEST(AvailableCopies - 1, 0) WHERE BookID = ?");
            $updateBook->execute([$bookId]);

            $_SESSION['flash_success'] = 'Borrow request approved successfully.';
        }
    } else {
        // REJECT ACTION: Change status of all duplicate pending requests to 'Rejected'
        $clearPending = $pdo->prepare("
            UPDATE booktransactions 
            SET Status = 'Rejected' 
            WHERE MemberID = ? AND BookID = ? AND TransactionType = ? AND Status = 'Pending'
        ");
        $clearPending->execute([$memberId, $bookId, $type]);

        $_SESSION['flash_success'] = 'Request rejected successfully.';
    }

    $pdo->commit();

    if (function_exists('log_activity')) {
        log_activity($pdo, 'Request ' . ucfirst($action) . 'd', "Librarian {$action}d {$type} for Book ID {$bookId}");
    }

    header('Location: ' . $staffDashboard);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = $e instanceof DomainException
        ? $e->getMessage()
        : 'An error occurred while processing the request.';
    header('Location: ' . $staffDashboard);
    exit;
}