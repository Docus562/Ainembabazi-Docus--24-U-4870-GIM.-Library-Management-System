<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)) {
    header('Location: login.php');
    exit;
}

$bookId = (int)($_POST['book_id'] ?? $_GET['id'] ?? 0);
if ($bookId <= 0) {
    $_SESSION['flash_error'] = 'Select a valid book to edit.';
    header('Location: admin.php');
    exit;
}

$bookStmt = $pdo->prepare("
    SELECT b.BookID, b.Title, b.ISBN, b.Description, b.PublicationYear,
           b.TotalCopies, b.AvailableCopies, a.AuthorName,
           c.CategoryName, p.PublisherName
    FROM books b
    LEFT JOIN authors a ON a.AuthorID = b.AuthorID
    LEFT JOIN categories c ON c.CategoryID = b.CategoryID
    LEFT JOIN publishers p ON p.PublisherID = b.PublisherID
    WHERE b.BookID = ?
");
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch(PDO::FETCH_ASSOC);
if (!$book) {
    $_SESSION['flash_error'] = 'Book not found.';
    header('Location: admin.php');
    exit;
}

$values = [
    'title' => $book['Title'],
    'isbn' => $book['ISBN'] ?? '',
    'description' => $book['Description'] ?? '',
    'publicationYear' => $book['PublicationYear'] ?? '',
    'totalCopies' => (string)$book['TotalCopies'],
    'author' => $book['AuthorName'] ?? '',
    'category' => $book['CategoryName'] ?? '',
    'publisher' => $book['PublisherName'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_valid_csrf_token();
    } catch (Throwable $csrfError) {
        $errors[] = $csrfError->getMessage();
    }

    foreach ($values as $field => $_value) {
        $values[$field] = trim((string)($_POST[$field] ?? ''));
    }

    if ($values['title'] === '' || strlen($values['title']) > 255) {
        $errors[] = 'Enter a book title of 1 to 255 characters.';
    }
    if ($values['isbn'] === '' || strlen($values['isbn']) > 20) {
        $errors[] = 'Enter an ISBN of 1 to 20 characters.';
    }
    if ($values['author'] === '' || strlen($values['author']) > 150) {
        $errors[] = 'Enter an author name of 1 to 150 characters.';
    }
    if ($values['category'] === '' || strlen($values['category']) > 100) {
        $errors[] = 'Enter a category name of 1 to 100 characters.';
    }
    if (strlen($values['publisher']) > 150) {
        $errors[] = 'Publisher name must be no longer than 150 characters.';
    }
    if ($values['totalCopies'] === '' || !ctype_digit($values['totalCopies']) || (int)$values['totalCopies'] > 100000) {
        $errors[] = 'Enter a valid total copy count.';
    }
    $publicationYear = null;
    if ($values['publicationYear'] !== '') {
        if (!ctype_digit($values['publicationYear']) || (int)$values['publicationYear'] < 1000 || (int)$values['publicationYear'] > 2100) {
            $errors[] = 'Enter a valid publication year between 1000 and 2100.';
        } else {
            $publicationYear = (int)$values['publicationYear'];
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stockStmt = $pdo->prepare('SELECT TotalCopies, AvailableCopies FROM books WHERE BookID = ? FOR UPDATE');
            $stockStmt->execute([$bookId]);
            $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);
            if (!$stock) {
                throw new RuntimeException('Book not found.');
            }

            $unavailableCopies = max(0, (int)$stock['TotalCopies'] - (int)$stock['AvailableCopies']);
            $totalCopies = (int)$values['totalCopies'];
            if ($totalCopies < $unavailableCopies) {
                throw new RuntimeException('Total copies cannot be less than the copies currently checked out or held (' . $unavailableCopies . ').');
            }
            $availableCopies = $totalCopies - $unavailableCopies;

            $authorStmt = $pdo->prepare('SELECT AuthorID FROM authors WHERE AuthorName = ? LIMIT 1');
            $authorStmt->execute([$values['author']]);
            $authorId = $authorStmt->fetchColumn();
            if (!$authorId) {
                $authorStmt = $pdo->prepare('INSERT INTO authors (AuthorName) VALUES (?)');
                $authorStmt->execute([$values['author']]);
                $authorId = (int)$pdo->lastInsertId();
            }

            $categoryStmt = $pdo->prepare('SELECT CategoryID FROM categories WHERE CategoryName = ? LIMIT 1');
            $categoryStmt->execute([$values['category']]);
            $categoryId = $categoryStmt->fetchColumn();
            if (!$categoryId) {
                $categoryStmt = $pdo->prepare('INSERT INTO categories (CategoryName, Description) VALUES (?, ?)');
                $categoryStmt->execute([$values['category'], 'Added from book editor']);
                $categoryId = (int)$pdo->lastInsertId();
            }

            $publisherId = null;
            if ($values['publisher'] !== '') {
                $publisherStmt = $pdo->prepare('SELECT PublisherID FROM publishers WHERE PublisherName = ? LIMIT 1');
                $publisherStmt->execute([$values['publisher']]);
                $publisherId = $publisherStmt->fetchColumn();
                if (!$publisherId) {
                    $publisherStmt = $pdo->prepare('INSERT INTO publishers (PublisherName) VALUES (?)');
                    $publisherStmt->execute([$values['publisher']]);
                    $publisherId = (int)$pdo->lastInsertId();
                }
            }

            $updateStmt = $pdo->prepare("
                UPDATE books
                SET Title = ?, ISBN = ?, Description = ?, PublicationYear = ?,
                    TotalCopies = ?, AvailableCopies = ?, AuthorID = ?, CategoryID = ?, PublisherID = ?
                WHERE BookID = ?
            ");
            $updateStmt->execute([
                $values['title'],
                $values['isbn'],
                $values['description'] !== '' ? $values['description'] : null,
                $publicationYear,
                $totalCopies,
                $availableCopies,
                (int)$authorId,
                (int)$categoryId,
                $publisherId !== null ? (int)$publisherId : null,
                $bookId,
            ]);

            log_activity($pdo, 'Book Updated', 'Updated book: ' . $values['title']);
            $pdo->commit();
            $_SESSION['flash_success'] = 'Book details updated.';
            header('Location: edit_book.php?id=' . $bookId);
            exit;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $error instanceof PDOException
                ? 'Unable to update the book. Check the database schema and ISBN uniqueness.'
                : $error->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero admin-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Catalog Management</span>
        <h1>Edit Book</h1>
        <p>Update catalog information and inventory for <?= htmlspecialchars($book['Title']) ?>.</p>
    </div>
</section>

<section class="admin-page">
    <div class="container admin-grid">
        <aside class="admin-sidebar reveal">
            <div class="admin-sidebar-title"><i class="fa-solid fa-shield-halved"></i><span>Library Menu</span></div>
            <nav class="admin-menu">
                <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'librarian_dashboard.php' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a class="active" href="admin.php"><i class="fa-solid fa-book"></i> Books</a>
                <a href="members.php"><i class="fa-solid fa-users"></i> Members</a>
                <a href="transactions.php"><i class="fa-solid fa-arrows-rotate"></i> Transactions</a>
                <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
            </nav>
        </aside>

        <main class="admin-content">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>

            <section class="admin-panel">
                <div class="panel-head">
                    <div>
                        <span class="section-tag">Book #<?= (int)$bookId ?></span>
                        <h2><?= htmlspecialchars($values['title']) ?></h2>
                    </div>
                    <a href="admin.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Books</a>
                </div>

                <form class="admin-form" method="POST" action="edit_book.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="book_id" value="<?= (int)$bookId ?>">

                    <div class="form-row form-row-admin">
                        <div class="form-group"><label for="title">Title</label><input id="title" name="title" maxlength="255" required value="<?= htmlspecialchars($values['title']) ?>"></div>
                        <div class="form-group"><label for="isbn">ISBN</label><input id="isbn" name="isbn" maxlength="20" required value="<?= htmlspecialchars($values['isbn']) ?>"></div>
                    </div>
                    <div class="form-row form-row-admin">
                        <div class="form-group"><label for="author">Author</label><input id="author" name="author" maxlength="150" required value="<?= htmlspecialchars($values['author']) ?>"></div>
                        <div class="form-group"><label for="category">Category</label><input id="category" name="category" maxlength="100" required value="<?= htmlspecialchars($values['category']) ?>"></div>
                    </div>
                    <div class="form-row form-row-admin">
                        <div class="form-group"><label for="publisher">Publisher</label><input id="publisher" name="publisher" maxlength="150" value="<?= htmlspecialchars($values['publisher']) ?>"></div>
                        <div class="form-group"><label for="publicationYear">Publication year</label><input type="number" id="publicationYear" name="publicationYear" min="1000" max="2100" value="<?= htmlspecialchars((string)$values['publicationYear']) ?>"></div>
                    </div>
                    <div class="form-group">
                        <label for="totalCopies">Total copies</label>
                        <input type="number" id="totalCopies" name="totalCopies" min="0" max="100000" required value="<?= htmlspecialchars($values['totalCopies']) ?>">
                        <small class="admin-book-meta">Currently <?= (int)$book['AvailableCopies'] ?> available; copies already checked out or held remain unavailable.</small>
                    </div>
                    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="5"><?= htmlspecialchars($values['description']) ?></textarea></div>
                    <div class="admin-form-actions">
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                        <a href="admin.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
