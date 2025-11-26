<?php
// Enable CORS for API access
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Include database connection
require_once '../connection/conn.php';

// Check database connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // Query to fetch all refugees with camp information
        $sql = "SELECT r.id, r.full_name, r.gender, r.age, r.camp_id, r.camp_name, r.registered_at 
                FROM refugees r 
                LEFT JOIN camps c ON r.camp_id = c.camp_id 
                ORDER BY r.full_name ASC";
        
        $result = $conn->query($sql);

        if ($result === FALSE) {
            throw new Exception("Query failed: " . $conn->error);
        }

        $refugees = [];
        while ($row = $result->fetch_assoc()) {
            // Format the data according to your database structure
            $refugees[] = [
                'id' => $row['id'],  // varchar(50)
                'full_name' => $row['full_name'],
                'gender' => $row['gender'],
                'age' => (int)$row['age'],
                'camp_id' => $row['camp_id'] ? (int)$row['camp_id'] : null,
                'camp_name' => $row['camp_name'] ?? 'Not Assigned',
                'registered_at' => $row['registered_at']
            ];
        }

        http_response_code(200);
        echo json_encode(['refugees' => $refugees]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

$conn->close();
?> 