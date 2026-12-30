<?php
if (isset($_GET['debug'])) {
    var_dump(
        $_SERVER['REQUEST_URI'],
        $_SERVER['SCRIPT_NAME'],
        $_SERVER['SCRIPT_FILENAME'],
        $_SERVER['PATH_INFO'] ?? null
    );
    exit;
}

require __DIR__ . '/public/index.php';