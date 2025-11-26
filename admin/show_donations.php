<?php
// Prevent any HTML output
error_reporting(0);
ini_set('display_errors', 0);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Include database configuration
require_once '../connection/conn.php';

try {
    // Check database connection
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // SQL query to join donations with donors and food items
  $sql = "SELECT 
                d.id,
                d.donor_id,
                d.food_item_id,
                d.quantity,
                d.camp_id,
                d.donated_at,
                d.status,
                dn.name as donor_name,
                dn.contact_info,
                dn.donor_type,
                dn.created_at as donor_created_at,
                f.name as food_item_name,
                f.unit,
                c.camp_name as camp_name
            FROM donations d
            LEFT JOIN donors dn ON d.donor_id = dn.id
            LEFT JOIN food_items f ON d.food_item_id = f.id
            LEFT JOIN camps c ON d.camp_id = c.camp_id
            ORDER BY d.donated_at DESC"; 

    $result = $conn->query($sql);

    if ($result === false) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $donations = array();
    
    while ($row = $result->fetch_assoc()) {
        // Format the donor type
        $row['donor_type'] = ucfirst($row['donor_type']);
        
        // Format dates
        if ($row['donated_at']) {
            $row['donated_at'] = date('Y-m-d H:i:s', strtotime($row['donated_at']));
        }
        if ($row['donor_created_at']) {
            $row['donor_created_at'] = date('Y-m-d H:i:s', strtotime($row['donor_created_at']));
        }
        
        // Add the row to donations array
        $donations[] = $row;
    }

    // Ensure we're sending valid JSON
    $response = array(
        'status' => 'success',
        'donations' => $donations
    );

    echo json_encode($response);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    $error_response = array(
        'status' => 'error',
        'message' => $e->getMessage()
    );
    echo json_encode($error_response);
    exit;
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?> 