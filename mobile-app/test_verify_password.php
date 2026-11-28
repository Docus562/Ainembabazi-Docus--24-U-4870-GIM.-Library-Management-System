<?php
$hash = '$2y$10$WSVDBKIWVJDoJ530QWEtDO9mcHR2PeZkPdn8MPPJJKrgqUf51EDwG';
foreach (array('Password@123', 'password', 'Password123', '123456', 'admin123', 'secret') as $pw) {
    echo $pw . ': ' . (password_verify($pw, $hash) ? 'ok' : 'no') . PHP_EOL;
}
