<?php
require_once __DIR__ . '/../public/admin/auth.php';

$valid = attempt_login('admin', 'Abyssinia2025!');
echo "Valid login test: " . ($valid['success'] ? 'SUCCESS' : 'FAILED: ' . $valid['message']) . "\n";

$invalid = attempt_login('admin', 'wrongpass');
echo "Invalid login test: " . (!$invalid['success'] ? 'SUCCESS (Blocked)' : 'FAILED') . "\n";

