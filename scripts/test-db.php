<?php
require_once __DIR__ . '/../public/api/db.php';
$pdo = get_db();
echo "DB Connected Successfully!\n";
echo "Admin Users: " . $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn() . "\n";
echo "Tours: " . $pdo->query("SELECT COUNT(*) FROM tours")->fetchColumn() . "\n";
echo "Feedback Reviews: " . $pdo->query("SELECT COUNT(*) FROM feedback_testimonials")->fetchColumn() . "\n";
echo "Blog Posts: " . $pdo->query("SELECT COUNT(*) FROM blog_posts")->fetchColumn() . "\n";
echo "Site Settings: " . $pdo->query("SELECT COUNT(*) FROM site_settings")->fetchColumn() . "\n";

