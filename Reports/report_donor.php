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
        $whereClause = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    }

    $sql = "SELECT 
                id,
                name,
                contact_info,
                donor_type,
                created_at
            FROM donors
            $whereClause
            ORDER BY created_at DESC";
    
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $donors = [];

    while ($row = $result->fetch_assoc()) {
        $donors[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        "message" => "Donor report fetched successfully",
        "data" => $donors
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    $conn->close();
}
?> 