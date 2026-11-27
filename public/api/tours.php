<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Public Tours API
 * Location: public/api/tours.php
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
    $slug = trim($_GET['slug'] ?? '');
    $pillarId = isset($_GET['pillar']) ? (int)$_GET['pillar'] : null;

    if (!empty($slug)) {
        // Fetch single tour
        $stmt = $pdo->prepare("SELECT * FROM tours WHERE slug = ? AND is_published = 1 LIMIT 1");
        $stmt->execute([$slug]);
        $tour = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tour) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Tour package not found.']);
            exit;
        }

        // Decode JSON fields
        $tour['galleryImages'] = json_decode($tour['gallery_images_json'] ?? '[]', true) ?: [];
        $tour['highlights']    = json_decode($tour['highlights_json'] ?? '[]', true) ?: [];
        $tour['destinations']  = json_decode($tour['destinations_json'] ?? '[]', true) ?: [];
        $tour['inclusions']    = json_decode($tour['inclusions_json'] ?? '[]', true) ?: [];
        $tour['exclusions']    = json_decode($tour['exclusions_json'] ?? '[]', true) ?: [];
        $tour['itinerary']     = json_decode($tour['itinerary_json'] ?? '[]', true) ?: [];

        echo json_encode(['status' => 'success', 'tour' => $tour]);
        exit;
    }

    // List tours
    $sql = "SELECT id, slug, title, pillar_id, pillar_title, category, duration, duration_days, routing, featured, hero_image, card_image, price, price_display, fitness_level, group_type, best_time FROM tours WHERE is_published = 1";
    $params = [];

    if ($pillarId) {
        $sql .= " AND pillar_id = ?";
        $params[] = $pillarId;
    }

    $sql .= " ORDER BY featured DESC, pillar_id ASC, id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'count'  => count($tours),
        'tours'  => $tours
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to fetch tour packages.']);
}
