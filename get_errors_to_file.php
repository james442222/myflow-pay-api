<?php
$lines = file('storage/logs/laravel.log');
$errors = [];
foreach(array_reverse($lines) as $line) {
    if (strpos($line, 'local.ERROR:') !== false) {
        $errors[] = $line;
        if (count($errors) >= 3) break;
    }
}
file_put_contents('last_errors.txt', implode("\n", $errors));
