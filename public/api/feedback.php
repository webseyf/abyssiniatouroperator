<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Public Feedback Submission API
 * Location: public/api/feedback.php
 * ==============================================================================
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed. POST required.']);
    exit;
}

require_once __DIR__ . '/db.php';
// Include mailer if available
if (file_exists(__DIR__ . '/mail-config.php')) {
    require_once __DIR__ . '/mail-config.php';
}

// Anti-Spam Honeypot
if (!empty($_POST['website_hp_check'])) {
    echo json_encode(['status' => 'success', 'message' => 'Thank you for your feedback!']);
    exit;
}

// Helper to safely get POST parameters across all SAPI environments
if (!function_exists('post_param')) {
    function post_param(string $key, string $default = ''): string {
        $val = $_POST[$key] ?? filter_input(INPUT_POST, $key);
        return is_string($val) ? trim($val) : $default;
    }
}

// Sanitize & validate inputs
$authorName     = htmlspecialchars(post_param('authorName'), ENT_QUOTES, 'UTF-8');
$authorEmail    = filter_var(post_param('authorEmail'), FILTER_SANITIZE_EMAIL);
$authorLocation = htmlspecialchars(post_param('authorLocation'), ENT_QUOTES, 'UTF-8');
$tripTaken      = htmlspecialchars(post_param('tripTaken'), ENT_QUOTES, 'UTF-8');
$rating         = (int)($_POST['rating'] ?? 5);
$message        = post_param('message');

// Validation
if (empty($authorName) || strlen($authorName) < 2) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please provide your name.']);
    exit;
}

if (!empty($authorEmail) && !filter_var($authorEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please provide a valid email address.']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    $rating = 5;
}

if (empty($message) || strlen($message) < 10) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please provide detailed feedback (at least 10 characters).']);
    exit;
}

// Clean message text for storage
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

// Core Requirement:
// "if it is 4-5star it automatically lists in testimonial page while admin can manage it"
$isApproved = ($rating >= 4) ? 1 : 0;
$approvedAt = $isApproved ? date('Y-m-d H:i:s') : null;

try {
    $pdo = get_db();
    $stmt = $pdo->prepare("
        INSERT INTO feedback_testimonials 
        (author_name, author_email, author_location, trip_taken, rating, message, is_approved, is_featured, source, approved_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'public_form', ?)
    ");
    $stmt->execute([
        $authorName,
        $authorEmail,
        $authorLocation ?: 'Global Traveler',
        $tripTaken ?: 'Private Ethiopian Expedition',
        $rating,
        $message,
        $isApproved,
        $approvedAt
    ]);

    $insertedId = $pdo->lastInsertId();

    // Send email alert to admin if SMTP function is available
    if (function_exists('send_abyssinian_mail')) {
        $subject = "⭐ New Traveler Review Received ({$rating}/5 Stars) from {$authorName}";
        $body = "
            <h2>New Expedition Feedback Submitted</h2>
            <p><strong>Reviewer:</strong> " . htmlspecialchars($authorName) . "</p>
            <p><strong>Email:</strong> " . htmlspecialchars($authorEmail) . "</p>
            <p><strong>Origin / Location:</strong> " . htmlspecialchars($authorLocation) . "</p>
            <p><strong>Itinerary / Scope:</strong> " . htmlspecialchars($tripTaken) . "</p>
            <p><strong>Rating:</strong> " . str_repeat('★', $rating) . " ({$rating} / 5 Stars)</p>
            <p><strong>Status:</strong> " . ($isApproved ? '<span style=\"color:green;font-weight:bold;\">Automatically Approved (4-5 Stars)</span>' : '<span style=\"color:#c69224;font-weight:bold;\">Pending Admin Review (&lt;4 Stars)</span>') . "</p>
            <hr />
            <p><strong>Feedback Message:</strong></p>
            <blockquote style=\"background:#f5efe5;padding:15px;border-left:4px solid #c69224;\">
                " . nl2br($message) . "
            </blockquote>
            <p><a href=\"https://abyssiniatouroperator.com/admin/feedback.php\" style=\"background:#1e5e44;color:#fff;padding:10px 18px;text-decoration:none;border-radius:4px;display:inline-block;\">Manage in Admin Dashboard</a></p>
        ";

        try {
            @send_abyssinian_mail([
                'to' => 'info@abyssiniatouroperator.com',
                'reply_to' => $authorEmail ?: 'info@abyssiniatouroperator.com',
                'subject' => $subject,
                'html' => $body
            ]);
        } catch (Exception $e) {
            // Mail fail shouldn't stop submission response
        }
    }

    echo json_encode([
        'status' => 'success',
        'message' => $isApproved 
            ? 'Thank you! Your verified review has been published and added to our traveler community.'
            : 'Thank you for your valuable feedback! Our team has received your submission.',
        'auto_approved' => (bool)$isApproved,
        'id' => $insertedId
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to save feedback at this moment. Please try again or contact us directly.'
    ]);
}
