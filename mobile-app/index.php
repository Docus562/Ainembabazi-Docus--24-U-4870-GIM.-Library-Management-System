<?php
require_once 'config/db.php';
require_once 'includes/header.php';

// Stats
$stats = [
    'books'   => $pdo->query("SELECT COUNT(*) FROM Books")->fetchColumn(),
    'members' => $pdo->query("SELECT COUNT(*) FROM Members")->fetchColumn(),
    'copies'  => $pdo->query("SELECT COALESCE(SUM(AvailableCopies), 0) FROM Books")->fetchColumn(),
    'reviews' => $pdo->query("SELECT COUNT(*) FROM Reviews")->fetchColumn(),
];

// Featured books
$featured = $pdo->query("
    SELECT b.BookID, b.Title, b.ISBN, b.AvailableCopies,
           a.AuthorName, c.CategoryName
    FROM Books b
    LEFT JOIN Authors a    ON b.AuthorID   = a.AuthorID
    LEFT JOIN Categories c ON b.CategoryID = c.CategoryID
    ORDER BY b.BookID DESC
    LIMIT 8
")->fetchAll();

// Categories
$categories = $pdo->query("
    SELECT CategoryID, CategoryName, Description
    FROM Categories
    ORDER BY CategoryName
    LIMIT 8
")->fetchAll();
?>

<!-- ============== HERO ============== -->
<section class="hero">
    <div class="hero-overlay"></div>
    <div class="container hero-content reveal">
        <span class="hero-tag"><i class="fa-solid fa-star"></i> Welcome to LibraTrack</span>
        <h1>Discover, Borrow &amp; <span>Enjoy Books</span></h1>
        <p>Search thousands of titles from our growing catalog. Reserve online, pick up in person — anytime, anywhere.</p>

        <form class="search-bar" action="books.php" method="GET">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" name="q" placeholder="Search by title, author, or ISBN...">
            <button type="submit">Search</button>
        </form>

        <div class="hero-badges">
            <span><i class="fa-solid fa-circle-check"></i> Free Membership</span>
            <span><i class="fa-solid fa-circle-check"></i> Online Reservation</span>
            <span><i class="fa-solid fa-circle-check"></i> 24/7 Catalog Access</span>
        </div>
    </div>
</section>

<!-- ============== STATS ============== -->
<section class="stats">
    <div class="container stats-grid">
        <div class="stat-card reveal">
            <div class="stat-icon"><i class="fa-solid fa-book"></i></div>
            <h2><?= number_format($stats['books']) ?></h2>
            <p>Books in Catalog</p>
        </div>
        <div class="stat-card reveal">
            <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
            <h2><?= number_format($stats['members']) ?></h2>
            <p>Registered Members</p>
        </div>
        <div class="stat-card reveal">
            <div class="stat-icon"><i class="fa-solid fa-layer-group"></i></div>
            <h2><?= number_format($stats['copies']) ?></h2>
            <p>Available Copies</p>
        </div>
        <div class="stat-card reveal">
            <div class="stat-icon"><i class="fa-solid fa-star"></i></div>
            <h2><?= number_format($stats['reviews']) ?></h2>
            <p>Member Reviews</p>
        </div>
    </div>
</section>

<!-- ============== FEATURED BOOKS ============== -->
<section class="featured">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <span class="section-tag">Top Picks</span>
                <h2>Featured Books</h2>
            </div>
            <a href="books.php" class="link-more">View all <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="book-grid">
            <?php if (empty($featured)): ?>
                <p class="empty-msg">No books yet. Add some from the admin panel.</p>
            <?php else: ?>
                <?php foreach ($featured as $book): ?>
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
                            <p class="author"><i class="fa-solid fa-feather-pointed"></i> <?= htmlspecialchars($book['AuthorName'] ?? 'Unknown Author') ?></p>
                            <div class="book-footer">
                                <span class="copies"><?= (int)$book['AvailableCopies'] ?> left</span>
                                <a href="book_details.php?id=<?= $book['BookID'] ?>" class="btn btn-sm btn-primary">Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============== CATEGORIES ============== -->
<section class="categories">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <span class="section-tag">Explore</span>
                <h2>Browse by Category</h2>
            </div>
            <a href="categories.php" class="link-more">All categories <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="category-grid">
            <?php if (empty($categories)): ?>
                <p class="empty-msg">No categories yet.</p>
            <?php else: ?>
                <?php
                $icons = ['fa-book','fa-flask','fa-landmark','fa-microchip','fa-briefcase','fa-child','fa-palette','fa-globe'];
                $i = 0;
                foreach ($categories as $cat):
                    $icon = $icons[$i % count($icons)]; $i++;
                ?>
                    <a href="books.php?category=<?= $cat['CategoryID'] ?>" class="category-card reveal">
                        <div class="cat-icon"><i class="fa-solid <?= $icon ?>"></i></div>
                        <h3><?= htmlspecialchars($cat['CategoryName']) ?></h3>
                        <p><?= htmlspecialchars($cat['Description'] ?? 'Explore titles') ?></p>
                        <span class="cat-link">Browse <i class="fa-solid fa-arrow-right"></i></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============== CTA ============== -->
<section class="cta">
    <div class="container cta-content reveal">
        <div class="cta-text">
            <h2>Not a member yet?</h2>
            <p>Join today and start borrowing books for free. It only takes a minute.</p>
        </div>
        <div class="cta-actions">
            <a href="register.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-user-plus"></i> Register Now</a>
            <a href="books.php" class="btn btn-ghost btn-lg"><i class="fa-solid fa-book-open"></i> Browse Books</a>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>