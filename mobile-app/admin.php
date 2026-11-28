<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

require_once 'includes/header.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        http_response_code(403);
        exit(htmlspecialchars($csrfError->getMessage()));
    }

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $availableCopies = (int)($_POST['availableCopies'] ?? 0);
    $publicationYear = trim($_POST['publicationYear'] ?? '');

    if ($title === '') $errors['title'] = 'Book title is required.';
    if ($author === '') $errors['author'] = 'Author name is required.';
    if ($category === '') $errors['category'] = 'Category is required.';
    if ($isbn === '') $errors['isbn'] = 'ISBN is required.';

    if (empty($errors)) {
        try {
            $authorStmt = $pdo->prepare("SELECT AuthorID FROM Authors WHERE AuthorName = ? LIMIT 1");
            $authorStmt->execute([$author]);
            $authorRow = $authorStmt->fetch();

            if (!$authorRow) {
                $insertAuthor = $pdo->prepare("INSERT INTO Authors (AuthorName) VALUES (?)");
                $insertAuthor->execute([$author]);
                $authorID = $pdo->lastInsertId();
            } else {
                $authorID = $authorRow['AuthorID'];
            }

            $categoryStmt = $pdo->prepare("SELECT CategoryID FROM Categories WHERE CategoryName = ? LIMIT 1");
            $categoryStmt->execute([$category]);
            $categoryRow = $categoryStmt->fetch();

            if (!$categoryRow) {
                $insertCategory = $pdo->prepare("INSERT INTO Categories (CategoryName, Description) VALUES (?, ?)");
                $insertCategory->execute([$category, 'Added from admin page']);
                $categoryID = $pdo->lastInsertId();
            } else {
                $categoryID = $categoryRow['CategoryID'];
            }

            $publisherStmt = $pdo->prepare("SELECT PublisherID FROM Publishers WHERE PublisherName = ? LIMIT 1");
            $publisherStmt->execute([$publisher]);
            $publisherRow = $publisherStmt->fetch();

            if (!$publisherRow) {
                $insertPublisher = $pdo->prepare("INSERT INTO Publishers (PublisherName) VALUES (?)");
                $insertPublisher->execute([$publisher]);
                $publisherID = $pdo->lastInsertId();
            } else {
                $publisherID = $publisherRow['PublisherID'];
            }

            $bookStmt = $pdo->prepare("
                INSERT INTO Books (Title, ISBN, Description, TotalCopies, AvailableCopies, PublicationYear,
                PublisherID, AuthorID, CategoryID)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $bookStmt->execute([
                $title,
                $isbn,
                $description,
                $availableCopies,
                $availableCopies,
                $publicationYear,
                $publisherID,
                $authorID,
                $categoryID,
            ]);

            log_activity($pdo, 'Book Added', 'Added book: ' . $title);

            $success = 'Book added successfully.';
        } catch (PDOException $e) {
            $errors['general'] = 'Unable to save the book. Please check your database fields.';
        }
    }
}

$stmt = $pdo->query("SELECT b.BookID, b.Title, b.ISBN, b.AvailableCopies, a.AuthorName, c.CategoryName FROM Books b LEFT JOIN Authors a ON b.AuthorID = a.AuthorID LEFT JOIN Categories c ON b.CategoryID = c.CategoryID ORDER BY b.Title ASC LIMIT 10");
$books = $stmt->fetchAll();
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Admin Panel</span>
        <h1>Library Administration</h1>
        <p>Manage the catalog, books, authors, categories, and library members.</p>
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
                <a class="active" href="admin.php"><i class="fa-solid fa-book"></i> Books</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="categories.php"><i class="fa-solid fa-list"></i> Categories</a>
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
                        <span class="section-tag">Add Book</span>
                        <h2>Book Management</h2>
                    </div>
                    <a href="books.php" class="btn btn-outline"><i class="fa-solid fa-book-open"></i> View Catalog</a>
                </div>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?= htmlspecialchars($errors['general']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="admin.php" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="title">Book Title <span class="req">*</span></label>
                            <input type="text" id="title" name="title" required>
                            <?php if (!empty($errors['title'])): ?><small class="err"><?= htmlspecialchars($errors['title']) ?></small><?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="isbn">ISBN <span class="req">*</span></label>
                            <input type="text" id="isbn" name="isbn" required>
                            <?php if (!empty($errors['isbn'])): ?><small class="err"><?= htmlspecialchars($errors['isbn']) ?></small><?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="author">Author <span class="req">*</span></label>
                            <input type="text" id="author" name="author" required>
                            <?php if (!empty($errors['author'])): ?><small class="err"><?= htmlspecialchars($errors['author']) ?></small><?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="publisher">Publisher</label>
                            <input type="text" id="publisher" name="publisher" value="LibraTrack Press">
                        </div>
                    </div>

                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="category">Category <span class="req">*</span></label>
                            <input type="text" id="category" name="category" required>
                            <?php if (!empty($errors['category'])): ?><small class="err"><?= htmlspecialchars($errors['category']) ?></small><?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="publicationYear">Publication Year</label>
                            <input type="number" id="publicationYear" name="publicationYear" min="1900" max="2100" value="2026">
                        </div>
                    </div>

                    <div class="form-row form-row-admin">
                        <div class="form-group">
                            <label for="availableCopies">Available Copies</label>
                            <input type="number" id="availableCopies" name="availableCopies" min="0" value="1">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4" placeholder="Book description..."></textarea>
                    </div>

                    <div class="admin-form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Save Book
                        </button>
                        <button type="reset" class="btn btn-ghost-dark">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </button>
                    </div>
                </form>
            </section>

            <section class="admin-panel admin-list-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Catalog</span>
                        <h2>Recent Books</h2>
                    </div>
                </div>

                <div class="admin-book-list">
                    <?php foreach ($books as $book): ?>
                        <div class="admin-book-row">
                            <div class="admin-book-info">
                                <span class="admin-book-title"><?= htmlspecialchars($book['Title']) ?></span>
                                <span class="admin-book-meta"><?= htmlspecialchars($book['AuthorName'] ?? 'Unknown Author') ?> • <?= htmlspecialchars($book['CategoryName'] ?? 'Uncategorized') ?></span>
                            </div>
                            <div class="admin-book-isbn"><?= htmlspecialchars($book['ISBN']) ?></div>
                            <div class="admin-copy-count"><?= (int)$book['AvailableCopies'] ?> copies</div>
                            <a href="edit_book.php?id=<?= (int)$book['BookID'] ?>" class="btn btn-outline btn-sm" aria-label="Edit <?= htmlspecialchars($book['Title'], ENT_QUOTES) ?>">
                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
