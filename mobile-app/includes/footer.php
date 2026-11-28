<?php
$sitePrefix = basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'manage' ? '../' : '';
?>
</main>

<footer class="footer">
    <div class="container footer-grid">

        <div class="footer-col footer-about">
            <a href="<?= $sitePrefix ?>index.php" class="footer-logo">
                <i class="fa-solid fa-book-open-reader"></i>
                <span>Libra<span>Track</span></span>
            </a>
            <p>
                A modern library management system for students, staff and readers.
                Borrow, reserve and discover titles from our growing catalog.
            </p>
            <div class="social-links">
                
            </div>
        </div>

        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="<?= $sitePrefix ?>books.php"><i class="fa-solid fa-angle-right"></i> Browse Books</a></li>
                <li><a href="<?= $sitePrefix ?>categories.php"><i class="fa-solid fa-angle-right"></i> Categories</a></li>
                <li><a href="<?= $sitePrefix ?>register.php"><i class="fa-solid fa-angle-right"></i> Become a Member</a></li>
                <li><a href="<?= $sitePrefix ?>login.php"><i class="fa-solid fa-angle-right"></i> Member Login</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Resources</h4>
            <ul>
                <li><a href="<?= $sitePrefix ?>about.php"><i class="fa-solid fa-angle-right"></i> About Us</a></li>
                <li><a href="<?= $sitePrefix ?>contact.php"><i class="fa-solid fa-angle-right"></i> Contact</a></li>
                <li><a href="<?= $sitePrefix ?>policies.php?page=rules"><i class="fa-solid fa-angle-right"></i> Borrowing Rules</a></li>
                <li><a href="<?= $sitePrefix ?>policies.php?page=privacy"><i class="fa-solid fa-angle-right"></i> Privacy Policy</a></li>
                <li><a href="<?= $sitePrefix ?>policies.php?page=terms"><i class="fa-solid fa-angle-right"></i> Terms of Service</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Contact Info</h4>
            <ul class="footer-contact">
                <li><i class="fa-solid fa-location-dot"></i>LibraryTrack, Uganda</li>
                <li><i class="fa-solid fa-phone"></i> 0789215421</li>
                <li><i class="fa-solid fa-envelope"></i> info@libratrack.com</li>
                <li><i class="fa-regular fa-clock"></i> Mon – Sat: 8:00 AM – 9:00 PM</li>
            </ul>
        </div>

    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?= date('Y') ?> LibraTrack. All rights reserved.</p>
            <p>Built with <i class="fa-solid fa-heart"></i> for readers</p>
        </div>
    </div>
</footer>

<script src="<?= $sitePrefix ?>assests/js/main.js"></script>
</body>
</html>