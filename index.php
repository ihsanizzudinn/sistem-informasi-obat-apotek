<?php
require_once __DIR__ . '/app/bootstrap.php';
redirect(currentUser() ? 'dashboard.php' : 'login.php');
