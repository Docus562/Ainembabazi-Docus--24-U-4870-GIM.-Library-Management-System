<?php
$pages = [
    'rules' => [
        'title' => 'Borrowing Rules',
        'intro' => 'These rules help keep library materials available and fair for all members.',
        'items' => [
            'Borrow and return books through the member portal or with a librarian.',
            'A standard loan lasts 7 days. One renewal can extend the due date by 7 additional days when approved.',
            'A fine of Shs 5,000 is charged for each day a book is overdue after its due date. A pending renewal request prevents fines until the request is decided.',
            'Borrowing and reservations are automatically blocked when a loan becomes more than 30 days overdue. Login, returns, and fine payments remain available; contact a librarian after returning the book to restore borrowing access.',
            'Receiving a fine restricts new borrowing for six months from the fine issue date. Paying or waiving the fine does not shorten this restriction.',
            'Return requests remain pending until a librarian records the physical return. Overdue charges, if applicable, must be settled before return approval.',
            'Reservations are queued in request order. When a copy is held for you, collect it within the three-day pickup window shown in your account.',
            'Keep your contact details current and report lost or damaged materials to library staff.',
        ],
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'intro' => 'LibraTrack uses account and circulation data to provide library services.',
        'items' => [
            'Member names, contact details, account credentials, requests, loans and fines are used to manage membership and library operations.',
            'Passwords are stored as password hashes. Staff access to member information is limited by their assigned system role.',
            'The system records relevant account and circulation actions in activity logs for operational accountability.',
            'Contact information may be used for service notices such as password recovery, due-date reminders and reservation pickup alerts.',
            'Ask library staff to correct your account details or explain how your records are handled.',
        ],
    ],
    'terms' => [
        'title' => 'Terms of Service',
        'intro' => 'Using this web system means you agree to use the library services responsibly.',
        'items' => [
            'Provide accurate membership details and protect your login credentials.',
            'Submit borrow, reserve, return and renewal requests only for your own account.',
            'A request is not approved until its status is updated by the library workflow.',
            'Follow the library borrowing rules and contact staff if a transaction or fine appears incorrect.',
            'The library may temporarily suspend account access when required to protect its collection or service.',
        ],
    ],
];
$key = $_GET['page'] ?? 'rules';
if (!isset($pages[$key])) {
    http_response_code(404);
    $key = 'rules';
}
$content = $pages[$key];
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero admin-hero"><div class="container page-hero-content reveal"><span class="section-tag light-tag">Library Information</span><h1><?= htmlspecialchars($content['title']) ?></h1><p><?= htmlspecialchars($content['intro']) ?></p></div></section>
<section class="admin-page"><div class="container"><article class="admin-panel">
    <h2><?= htmlspecialchars($content['title']) ?></h2>
    <ul><?php foreach ($content['items'] as $item): ?><li><?= htmlspecialchars($item) ?></li><?php endforeach; ?></ul>
    <nav aria-label="Library policies">
        <a class="btn btn-outline" href="policies.php?page=rules">Borrowing Rules</a>
        <a class="btn btn-outline" href="policies.php?page=privacy">Privacy Policy</a>
        <a class="btn btn-outline" href="policies.php?page=terms">Terms of Service</a>
    </nav>
</article></div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
