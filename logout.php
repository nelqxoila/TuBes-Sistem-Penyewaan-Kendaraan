<?php
/**
 * logout.php
 * Menghancurkan session dan mengarahkan kembali ke halaman login.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$userId = $_SESSION['user_id'] ?? null;

clearRememberMeToken($pdo, $userId ? (int) $userId : null);

$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . 'login.php');
exit;
