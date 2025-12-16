<?php
require_once 'config.php';
require_once 'includes.php';


if (isLoggedIn()) {
    logAktivitas($_SESSION['user_id'], 'Logout', 'User melakukan logout');
}

session_destroy();

header('Location: index.php?logout=1');
exit();
?>