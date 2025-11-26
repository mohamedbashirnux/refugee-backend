<?php
// Enable CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../connection/conn.php';

try {
    // Get date filter parameter
    $dateFilter = $_GET['date_filter'] ?? 'all';
    
    // Build WHERE clause based on date filter
    $whereClause = '';
    if ($dateFilter !== 'all') {
        $days = intval($dateFilter);
        $whereClause = "WHERE d.given_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    }

    $sql = "SELECT 
                d.id as distribution_id,
                d.refugee_id,
                d.camp_id,
                d.food_item_id,
                d.quantity,
                d.given_at,
                r.full_name as refugee_name,
                r.gender as refugee_gender,
                r.age as refugee_age,
                r.camp_name,
                r.registered_at
            FROM distributions d
            LEFT JOIN refugees r ON d.refugee_id = r.id
            $whereClause
            ORDER BY d.given_at DESC";
    
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $distributions = [];

    while ($row = $result->fetch_assoc()) {
        $distributions[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        "message" => "Distribution report fetched successfully",
        "data" => $distributions
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    $conn->close();
}
?> 