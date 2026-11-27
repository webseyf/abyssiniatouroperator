<?php
/**
 * Admin Sign Out Handler
 */
require_once __DIR__ . '/auth.php';
logout();
header('Location: /admin/login.php?logged_out=1');
exit;

