<?php
require_once __DIR__ . '/app/bootstrap.php';
if (requestMethod() === 'POST') {
    csrfCheck();
    $_SESSION = [];
    session_destroy();
}
redirect('login.php');
