<?php
require_once __DIR__ . '/includes/init.php';
session_unset();
session_destroy();
redirect('/smart-library-system/auth.php');
?>

