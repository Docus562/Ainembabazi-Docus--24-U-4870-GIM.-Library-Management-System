<?php
require_once 'config/db.php';
require_once 'includes/header.php';
?>

<section class="page-hero about-hero">
    <div class="container page-hero-content reveal">
        <span class="section-tag light-tag">About LibraTrack</span>
        <h1>Our Library, Your Learning Journey</h1>
        <p>We believe every reader deserves a welcoming place to study, discover, grow, and connect.</p>
    </div>
</section>

<section class="about-story">
    <div class="container about-story-grid">
        <div class="about-story-copy reveal">
            <span class="section-tag">Who We Are</span>
            <h2>A community library for curious minds</h2>
            <p>
                LibraTrack is a modern library system designed to make reading, learning,
                and knowledge sharing easy for students, staff, and lifelong learners.
            </p>
            <p>
                Our goal is to bring books, technology, and discovery together in one
                inviting space where every member can borrow, explore, and return to learning.
            </p>

            <div class="about-feature-list">
                <div class="about-feature">
                    <i class="fa-solid fa-book-open-reader"></i>
                    <div>
                        <h3>Reading Culture</h3>
                        <p>We promote reading through access, discovery, and learning programs.</p>
                    </div>
                </div>
                <div class="about-feature">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <div>
                        <h3>Academic Support</h3>
                        <p>Our catalog supports research, study, teaching, and personal growth.</p>
                    </div>
                </div>
                <div class="about-feature">
                    <i class="fa-solid fa-users"></i>
                    <div>
                        <h3>Community Space</h3>
                        <p>Readers meet, learn, and exchange ideas in a welcoming environment.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="about-image-stack reveal">
            <div class="about-main-image">
                <img src="https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1300&q=80" alt="Library shelves">
            </div>
            <div class="about-floating-card">
                <span class="floating-number">25+</span>
                <span class="floating-text">Reading Programs</span>
            </div>
        </div>
    </div>
</section>

<section class="about-mission">
    <div class="container mission-grid">
        <div class="mission-card reveal">
            <i class="fa-solid fa-bullseye"></i>
            <h3>Our Mission</h3>
            <p>To provide inclusive access to knowledge, literacy, and lifelong learning for everyone.</p>
        </div>
        <div class="mission-card reveal">
            <i class="fa-solid fa-eye"></i>
            <h3>Our Vision</h3>
            <p>To become a leading digital-first community learning hub powered by books and ideas.</p>
        </div>
        <div class="mission-card reveal">
            <i class="fa-solid fa-heart"></i>
            <h3>Our Values</h3>
            <p>Access, curiosity, inclusion, collaboration, and excellence in every learning experience.</p>
        </div>
    </div>
</section>

<section class="about-gallery">
    <div class="container">
        <div class="section-header centered reveal">
            <div>
                <span class="section-tag">Our Space</span>
                <h2>Learning in a peaceful environment</h2>
            </div>
        </div>

        <div class="gallery-grid">
            <div class="gallery-card reveal">
                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=900&q=80" alt="Readers learning together">
                <div class="gallery-card-caption">
                    <h3>Study Sessions</h3>
                    <p>Shared learning and guided discovery.</p>
                </div>
            </div>
            <div class="gallery-card reveal">
                <img src="https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=900&q=80" alt="Books on table">
                <div class="gallery-card-caption">
                    <h3>Book Discovery</h3>
                    <p>Fresh ideas for every reading interest.</p>
                </div>
            </div>
            <div class="gallery-card reveal">
                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=900&q=80" alt="Learning space">
                <div class="gallery-card-caption">
                    <h3>Learning Community</h3>
                    <p>Readers, learners, and researchers.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container cta-content">
        <div>
            <span class="section-tag light-tag">Become Part of Us</span>
            <h2>Join the LibraTrack community</h2>
            <p>Discover books, join reading programs, and start your learning journey with us.</p>
        </div>
        <div class="cta-actions">
            <a href="register.php" class="btn btn-primary">Create Member Account</a>
            <a href="books.php" class="btn btn-ghost">Browse Books</a>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
