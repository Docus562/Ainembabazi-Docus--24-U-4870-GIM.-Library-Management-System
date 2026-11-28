<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT b.BookID, b.Title, b.ISBN,
           b.Genre AS Description,
           b.AvailableCopies,
           b.PublicationYear,
           a.AuthorName,
           c.CategoryName,
           p.PublisherName AS Publisher
    FROM Books b
    LEFT JOIN Authors a ON b.AuthorID = a.AuthorID
    LEFT JOIN Categories c ON b.CategoryID = c.CategoryID
    LEFT JOIN Publishers p ON b.PublisherID = p.PublisherID
    WHERE b.BookID = ?
    LIMIT 1
");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    header('Location: books.php');
    exit;
}

$reviewStmt = $pdo->prepare("
    SELECT r.ReviewID, r.Rating, r.ReviewText, r.ReviewDate,
           CONCAT(m.Firstname, ' ', m.Lastname) AS MemberName
    FROM reviews r
    JOIN members m ON m.MemberID = r.MemberID
    WHERE r.BookID = ?
    ORDER BY r.ReviewDate DESC, r.ReviewID DESC
");
$reviewStmt->execute([$id]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

$csrfToken = null;
$borrowingRestriction = null;
$overdueBorrowingBlock = null;
$hasBorrowedBook = false;
$memberBookRequest = null;
if (isset($_SESSION['member_id'])) {
    $csrfToken = csrf_token();
    $borrowingRestriction = member_borrowing_restriction_message($pdo, (int)$_SESSION['member_id']);
    $overdueBorrowingBlock = member_overdue_borrowing_block_message($pdo, (int)$_SESSION['member_id']);
    $borrowedStmt = $pdo->prepare("SELECT 1 FROM booktransactions
        WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Check Out'
          AND Status IN ('Active', 'Overdue', 'Completed')
        LIMIT 1");
    $borrowedStmt->execute([(int)$_SESSION['member_id'], $id]);
    $hasBorrowedBook = (bool)$borrowedStmt->fetchColumn();
    $requestStmt = $pdo->prepare("
        SELECT TransactionID, TransactionType, Status
        FROM booktransactions
        WHERE MemberID = ? AND BookID = ?
          AND (
              (TransactionType = 'Check Out' AND Status IN ('Pending', 'Active', 'Overdue'))
              OR (TransactionType = 'Reserve' AND Status IN ('Pending', 'Active'))
          )
        ORDER BY TransactionID DESC
        LIMIT 1
    ");
    $requestStmt->execute([(int)$_SESSION['member_id'], $id]);
    $memberBookRequest = $requestStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$success = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<section class="page-hero book-detail-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Book Details</span>
        <h1><?= htmlspecialchars($book['Title']) ?></h1>
        <p><?= htmlspecialchars($book['AuthorName'] ?? 'Unknown Author') ?> • <?= htmlspecialchars($book['CategoryName'] ?? 'Uncategorized') ?></p>
    </div>
</section>

<section class="book-detail-page">
    <div class="container detail-grid">
        <div class="detail-cover-card reveal">
            <div class="detail-cover">
                <span><?= strtoupper(substr($book['Title'], 0, 1)) ?></span>
            </div>
            <div class="detail-cover-meta">
                <span class="available-status <?= $book['AvailableCopies'] > 0 ? 'available' : 'unavailable' ?>">
                    <?= $book['AvailableCopies'] > 0 ? 'Available Now' : 'Currently Unavailable' ?>
                </span>
                <span class="copies-count"><?= (int)$book['AvailableCopies'] ?> copies available</span>
            </div>
        </div>

        <div class="detail-content reveal">
            <div class="detail-heading">
                <span class="section-tag"><?= htmlspecialchars($book['CategoryName'] ?? 'Uncategorized') ?></span>
                <h2><?= htmlspecialchars($book['Title']) ?></h2>
                <p class="detail-author">
                    <i class="fa-solid fa-feather-pointed"></i>
                    <?= htmlspecialchars($book['AuthorName'] ?? 'Unknown Author') ?>
                </p>
            </div>

            <div class="detail-meta">
                <div>
                    <span class="meta-label">ISBN</span>
                    <span class="meta-value"><?= htmlspecialchars($book['ISBN'] ?? 'N/A') ?></span>
                </div>
                <div>
                    <span class="meta-label">Publisher</span>
                    <span class="meta-value"><?= htmlspecialchars($book['Publisher'] ?? 'Library Collection') ?></span>
                </div>
                <div>
                    <span class="meta-label">Publication Year</span>
                    <span class="meta-value"><?= htmlspecialchars($book['PublicationYear'] ?? 'N/A') ?></span>
                </div>
            </div>

            <div class="detail-description">
                <h3>About this book</h3>
                <p><?= htmlspecialchars($book['Description'] ?? 'No description available for this title.') ?></p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($borrowingRestriction)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($borrowingRestriction) ?></div>
            <?php endif; ?>

            <div class="detail-actions">
                <?php if (isset($_SESSION['member_id'])): ?>
                    <?php if ($memberBookRequest && $memberBookRequest['TransactionType'] === 'Check Out' && $memberBookRequest['Status'] === 'Pending'): ?>
                        <div class="alert alert-success">
                            Your borrow request is waiting for librarian approval.
                            <a href="my_requests.php">View all my requests</a>.
                        </div>
                        <form method="POST" action="cancel_request.php" onsubmit="return confirm('Cancel this pending borrow request?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="transaction_id" value="<?= (int)$memberBookRequest['TransactionID'] ?>">
                            <button type="submit" class="btn btn-outline">Cancel Pending Request</button>
                        </form>
                    <?php elseif ($memberBookRequest && $memberBookRequest['TransactionType'] === 'Check Out' && in_array($memberBookRequest['Status'], ['Active', 'Overdue'], true)): ?>
                        <div class="alert alert-success">You already have this book checked out. <a href="dashboard.php">View your dashboard</a>.</div>
                    <?php elseif ($memberBookRequest && $memberBookRequest['TransactionType'] === 'Reserve' && $memberBookRequest['Status'] === 'Pending'): ?>
                        <div class="alert alert-success">You are in the reservation queue. <a href="my_requests.php">View your queue position</a>.</div>
                    <?php elseif ($memberBookRequest && $memberBookRequest['TransactionType'] === 'Reserve' && $memberBookRequest['Status'] === 'Active'): ?>
                        <div class="alert alert-success">A copy is ready for pickup. <a href="my_requests.php">View pickup details</a>.</div>
                    <?php else: ?>
                        <?php if ($overdueBorrowingBlock !== null): ?>
                            <span class="btn btn-disabled" aria-disabled="true">Borrowing Temporarily Blocked</span>
                        <?php elseif ((int)$book['AvailableCopies'] > 0 && $borrowingRestriction !== null): ?>
                            <span class="btn btn-disabled" aria-disabled="true">Borrowing Temporarily Restricted</span>
                        <?php elseif ((int)$book['AvailableCopies'] > 0): ?>
                            <form method="POST" action="borrow_book.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="book_id" value="<?= (int)$book['BookID'] ?>">
                                <input type="hidden" name="action" value="borrow">
                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-book-reader"></i> Request to Borrow</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" action="borrow_book.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="book_id" value="<?= (int)$book['BookID'] ?>">
                                <input type="hidden" name="action" value="reserve">
                                <button type="submit" class="btn btn-outline"><i class="fa-solid fa-bookmark"></i> Join Reservation Queue</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary"><i class="fa-solid fa-right-to-bracket"></i> Log in to Borrow or Reserve</a>
                <?php endif; ?>
                <a href="books.php" class="btn btn-ghost-dark"><i class="fa-solid fa-arrow-left"></i> Back to Books</a>
            </div>

            <div class="detail-reviews">
                <div class="review-head">
                    <h3>Member Reviews</h3>
                    <span class="review-count"><?= count($reviews) ?> Reviews</span>
                </div>
                <div class="review-list">
                    <?php if (empty($reviews)): ?>
                        <p>No reviews yet. Be the first to review this book.</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <article class="review-card">
                                <div aria-label="Rating: <?= (int)$review['Rating'] ?> out of 5">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <i class="fa-<?= $star <= (int)$review['Rating'] ? 'solid' : 'regular' ?> fa-star" aria-hidden="true"></i>
                                    <?php endfor; ?>
                                </div>
                                <p><?= nl2br(htmlspecialchars($review['ReviewText'])) ?></p>
                                <small><?= htmlspecialchars($review['MemberName']) ?> · <?= date('M d, Y', strtotime($review['ReviewDate'])) ?></small>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="review-form" id="review-form">
                    <h3>Write a Review</h3>
                    <?php if (isset($_SESSION['member_id']) && !empty($hasBorrowedBook)): ?>
                        <form method="POST" action="submit_review.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="book_id" value="<?= (int)$book['BookID'] ?>">
                            <label for="rating">Rating</label>
                            <select id="rating" name="rating" required>
                                <option value="">Choose a rating</option>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Very good</option>
                                <option value="3">3 - Good</option>
                                <option value="2">2 - Fair</option>
                                <option value="1">1 - Poor</option>
                            </select>
                            <label for="review_text">Your review</label>
                            <textarea id="review_text" name="review_text" rows="4" maxlength="5000" required></textarea>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit Review</button>
                        </form>
                    <?php elseif (isset($_SESSION['member_id'])): ?>
                        <p>You must borrow this book before you can write a review.</p>
                    <?php else: ?>
                        <p><a href="login.php">Log in</a> as a member to write a review.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
