<?php
// Enable CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once '../connection/conn.php';

$tables = [
    'admins',
    'camps',
    'distributions',
    'donations',
    'donors',
    'food_items',
    'refugees',
    'stock'
];

$response = [];

try {
    foreach ($tables as $table) {
        $query = "SELECT COUNT(*) AS total FROM `$table`";
        $result = $conn->query($query);

        if ($result && $row = $result->fetch_assoc()) {
            $response[$table] = (int)$row['total'];
        } else {
            $response[$table] = 0;
        }
    }

    http_response_code(200);
    echo json_encode(['status' => 'success', 'data' => $response]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to fetch counts',
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
