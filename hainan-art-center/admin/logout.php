<?php
require_once __DIR__ . '/includes/auth.php';
admin_logout();
header('Location: ' . ADMIN_URL . '/login.php');
exit;
