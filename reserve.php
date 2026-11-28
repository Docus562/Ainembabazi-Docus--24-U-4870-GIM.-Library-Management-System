<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Reservation requests must be submitted using the reservation form.');
}
$_POST['action'] = 'reserve';
require __DIR__ . '/borrow_book.php';
