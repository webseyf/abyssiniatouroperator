<?php
// Test testimonials GET
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
require __DIR__ . '/../public/api/testimonials.php';
$output = ob_get_clean();
echo "--- TESTIMONIALS API OUTPUT ---\n";
echo substr($output, 0, 300) . "...\n";

// Test feedback POST (5 stars -> auto approved)
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'authorName' => 'Hannah Schmidt',
    'authorEmail' => 'hannah.s@example.de',
    'authorLocation' => 'Munich, Germany',
    'tripTaken' => '4-Day Danakil Depression Expedition',
    'rating' => 5,
    'message' => 'An absolute masterclass in extreme expedition logistics. Seeing the Erta Ale active lava crater under the night sky was breathtaking!'
];
ob_start();
require __DIR__ . '/../public/api/feedback.php';
$postOutput = ob_get_clean();
echo "--- FEEDBACK POST OUTPUT (5 STARS) ---\n";
echo $postOutput . "\n";

// Test feedback POST (3 stars -> pending approval)
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'authorName' => 'Test Traveler',
    'authorEmail' => 'test@travel.com',
    'rating' => 3,
    'message' => 'Average tour trip with some delays in domestic flight schedules.'
];
ob_start();
require __DIR__ . '/../public/api/feedback.php';
$pendingOutput = ob_get_clean();
echo "--- FEEDBACK POST OUTPUT (3 STARS) ---\n";
echo $pendingOutput . "\n";
