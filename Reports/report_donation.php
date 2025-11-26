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
        $whereClause = "WHERE d.donated_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    }

    $sql = "SELECT 
                d.id as donation_id,
                d.donor_id,
                donor.name as donor_name,
                donor.contact_info as donor_contact,
                donor.donor_type,
                d.food_item_id,
                fi.name as food_item_name,
                d.quantity,
                d.camp_id,
                c.camp_name,
                c.location as camp_location,
                d.donated_at,
                d.status
            FROM donations d
            LEFT JOIN donors donor ON d.donor_id = donor.id
            LEFT JOIN food_items fi ON d.food_item_id = fi.id
            LEFT JOIN camps c ON d.camp_id = c.camp_id
            $whereClause
            ORDER BY d.donated_at DESC";
    
    $result = $conn->query($sql);

    $donations = [];

    while ($row = $result->fetch_assoc()) {
        $donations[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        "message" => "Donation report fetched successfully",
        "data" => $donations
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    $conn->close();
}
?> 