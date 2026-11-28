<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/header.php';

$q = trim($_GET['q'] ?? '');
$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(
        b.Title LIKE ? OR
        a.AuthorName LIKE ? OR
        c.CategoryName LIKE ? OR
        b.ISBN LIKE ?
    )";
    $search = "%{$q}%";
    $params = [$search, $search, $search, $search];
}

$sql = "
    SELECT b.BookID, b.Title, b.ISBN, b.AvailableCopies,
           a.AuthorName, c.CategoryName
    FROM Books b
    LEFT JOIN Authors a ON b.AuthorID = a.AuthorID
    LEFT JOIN Categories c ON b.CategoryID = c.CategoryID";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY b.Title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
?>

<section class="page-hero books-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Book Catalog</span>
        <h1>Discover your next read</h1>
        <p>Browse our collection of books, research titles, stories, and learning resources.</p>

        <form class="search-bar compact-search" action="books.php" method="GET">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search by title, author, category, or ISBN...">
            <button type="submit">Search</button>
        </form>
    </div>
</section>

<section class="books-page">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <span class="section-tag">Library Collection</span>
                <h2><?= empty($q) ? 'All Books' : 'Search Results' ?></h2>
            </div>
            <a href="index.php" class="link-more">Back to Home <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <?php if (empty($books)): ?>
            <div class="empty-state reveal">
                <i class="fa-solid fa-book-open-reader"></i>
                <h3>No books found</h3>
                <p>Try another search or visit the full library collection.</p>
                <a href="books.php" class="btn btn-primary">Reset Search</a>
            </div>
        <?php else: ?>
            <div class="book-grid books-grid">
                <?php foreach ($books as $book): ?>
                    <div class="book-card reveal">
                        <div class="book-cover">
                            <span><?= strtoupper(substr($book['Title'], 0, 1)) ?></span>
                            <span class="badge-float <?= $book['AvailableCopies'] > 0 ? 'available' : 'unavailable' ?>">
                                <?= $book['AvailableCopies'] > 0 ? 'Available' : 'Out of Stock' ?>
                            </span>
                        </div>
                        <div class="book-info">
                            <p class="category"><?= htmlspecialchars($book['CategoryName'] ?? 'Uncategorized') ?></p>
                            <h3 title="<?= htmlspecialchars($book['Title']) ?>"><?= htmlspecialchars($book['Title']) ?></h3>
                            <p class="author">
                                <i class="fa-solid fa-feather-pointed"></i>
                                <?= htmlspecialchars($book['AuthorName'] ?? 'Unknown Author') ?>
                            </p>
                            <p class="isbn-line">
                                <i class="fa-solid fa-barcode"></i>
                                <?= htmlspecialchars($book['ISBN'] ?? 'N/A') ?>
                            </p>
                            <div class="book-footer">
                                <span class="copies"><?= (int)$book['AvailableCopies'] ?> copies left</span>
                                <div class="book-footer-actions">
                                    <a href="book_details.php?id=<?= (int)$book['BookID'] ?>" class="btn btn-sm btn-primary">Details</a>
                                    <?php if (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)): ?>
                                        <a href="edit_book.php?id=<?= (int)$book['BookID'] ?>" class="btn btn-sm btn-outline" aria-label="Edit <?= htmlspecialchars($book['Title'], ENT_QUOTES) ?>">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
