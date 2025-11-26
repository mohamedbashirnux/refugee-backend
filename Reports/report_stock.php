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
        $whereClause = "WHERE s.updated_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    }

    $sql = "SELECT 
                s.id as stock_id,
                s.food_item_id,
                fi.name as food_item_name,
                fi.unit,
                s.quantity,
                s.camp_id,
                c.camp_name,
                c.location as camp_location,
                s.updated_at
            FROM stock s
            LEFT JOIN food_items fi ON s.food_item_id = fi.id
            LEFT JOIN camps c ON s.camp_id = c.camp_id
            $whereClause
            ORDER BY s.updated_at DESC";
    
    $result = $conn->query($sql);

    $stock = [];

    while ($row = $result->fetch_assoc()) {
        $stock[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        "message" => "Stock report fetched successfully",
        "data" => $stock
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    $conn->close();
}
?> 