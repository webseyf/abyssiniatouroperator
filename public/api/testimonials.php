<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Public Testimonials & Reviews API
 * Location: public/api/testimonials.php
 * ==============================================================================
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/db.php';

try {
    $pdo = get_db();
    $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 50;

    $stmt = $pdo->prepare("
        SELECT 
            id,
            author_name AS author,
            author_location AS location,
            trip_taken AS itineraryOrScope,
            rating,
            message AS quote,
            is_featured,
            source,
            created_at
        FROM feedback_testimonials
        WHERE is_approved = 1
        ORDER BY is_featured DESC, id DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate dynamic stats
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_reviews,
            AVG(rating) as avg_rating
        FROM feedback_testimonials
        WHERE is_approved = 1
    ");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    $avgRating = $stats && $stats['avg_rating'] 
        ? number_format((float)$stats['avg_rating'], 1) 
        : '4.9';

    echo json_encode([
        'status' => 'success',
        'stats' => [
            'total' => (int)($stats['total_reviews'] ?? count($testimonials)),
            'averageRating' => $avgRating . ' / 5.0'
        ],
        'testimonials' => $testimonials
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to load testimonials at this time.'
    ]);
}

