<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/header.php';

$stmt = $pdo->query("
    SELECT CategoryID, CategoryName, Description
    FROM Categories
    ORDER BY CategoryName ASC
");
$categories = $stmt->fetchAll();
?>

<section class="page-hero categories-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">Browse Categories</span>
        <h1>Find books by subject</h1>
        <p>Explore our library collection across learning, research, literature, technology, and creative culture.</p>
    </div>
</section>

<section class="categories-page">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <span class="section-tag">Library Categories</span>
                <h2>Reading Collections</h2>
            </div>
            <a href="books.php" class="link-more">View all books <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <?php if (empty($categories)): ?>
            <div class="empty-state reveal">
                <i class="fa-solid fa-layer-group"></i>
                <h3>No categories found</h3>
                <p>Categories will appear here when the library catalog is ready.</p>
            </div>
        <?php else: ?>
            <div class="category-grid categories-grid">
                <?php foreach ($categories as $category): ?>
                    <div class="category-card reveal">
                        <div class="cat-icon">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <h3><?= htmlspecialchars($category['CategoryName']) ?></h3>
                        <p><?= htmlspecialchars($category['Description'] ?? 'Explore books in this category.') ?></p>
                        <a href="books.php?q=<?= urlencode($category['CategoryName']) ?>" class="cat-link">
                            Browse books <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
