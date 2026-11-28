<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$memberId = require_active_member($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	$_SESSION['flash_error'] = 'Submit your review using the review form.';
	header('Location: books.php');
	exit;
}

$bookId = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);
$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
$reviewText = trim($_POST['review_text'] ?? '');
$csrfToken = $_POST['csrf_token'] ?? '';

if (!isset($_SESSION['csrf_token']) || !is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
	$_SESSION['flash_error'] = 'Your session expired. Please try submitting your review again.';
	header('Location: ' . ($bookId ? 'book_details.php?id=' . $bookId : 'books.php'));
	exit;
}

if (!$bookId || $bookId <= 0 || !$rating || $rating < 1 || $rating > 5 || $reviewText === '' || strlen($reviewText) > 5000) {
	$_SESSION['flash_error'] = 'Please select a rating and enter a review of no more than 5000 characters.';
	header('Location: ' . ($bookId && $bookId > 0 ? 'book_details.php?id=' . $bookId : 'books.php'));
	exit;
}

$bookStmt = $pdo->prepare('SELECT Title FROM books WHERE BookID = ?');
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch(PDO::FETCH_ASSOC);
if (!$book) {
	$_SESSION['flash_error'] = 'The selected book could not be found.';
	header('Location: books.php');
	exit;
}

$borrowStmt = $pdo->prepare("SELECT 1 FROM booktransactions
	WHERE MemberID = ? AND BookID = ? AND TransactionType = 'Check Out'
	  AND Status IN ('Active', 'Overdue', 'Completed')
	LIMIT 1");
$borrowStmt->execute([$memberId, $bookId]);
if (!$borrowStmt->fetchColumn()) {
	$_SESSION['flash_error'] = 'You must borrow this book before you can review it.';
	header('Location: book_details.php?id=' . $bookId);
	exit;
}

try {
	$stmt = $pdo->prepare('
		INSERT INTO reviews (BookID, MemberID, Rating, ReviewText)
		VALUES (?, ?, ?, ?)
	');
	$stmt->execute([$bookId, $memberId, $rating, $reviewText]);
	log_activity($pdo, 'Book Review Submitted', sprintf('Member submitted a %d-star review for %s.', $rating, $book['Title']));

	$_SESSION['flash_success'] = 'Your review has been submitted.';
} catch (PDOException $e) {
	$_SESSION['flash_error'] = 'Unable to save your review. Please try again.';
}

header('Location: book_details.php?id=' . $bookId);
exit;
