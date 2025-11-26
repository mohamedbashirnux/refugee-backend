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
        $whereClause = "WHERE r.registered_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    }

    $sql = "SELECT 
                r.id as refugee_id,
                r.full_name,
                r.gender,
                r.age,
                r.camp_id,
                c.camp_name,
                c.location as camp_location,
                r.registered_at
            FROM refugees r
            LEFT JOIN camps c ON r.camp_id = c.camp_id
            $whereClause
            ORDER BY r.registered_at DESC";
    
    $result = $conn->query($sql);

    $refugees = [];

    while ($row = $result->fetch_assoc()) {
        $refugees[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        "message" => "Refugee report fetched successfully",
        "data" => $refugees
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    $conn->close();
}
?> 