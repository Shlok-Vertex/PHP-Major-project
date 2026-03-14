<?php
// logout.php — Session destroy and redirect
require_once 'config.php';

$_SESSION['flash'][] = ['message' => 'You have been logged out.', 'type' => 'info'];
session_destroy();
header('Location: ' . SITE_URL . 'login.php');
exit;
