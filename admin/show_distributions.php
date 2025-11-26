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

// SQL to join all relevant info
$sql = "
    SELECT 
        d.id AS distribution_id,
        d.refugee_id,
        r.full_name AS refugee_name,
        d.camp_id,
        c.camp_name,
        d.food_item_id,
        f.name AS food_name,
        f.unit,
        d.quantity,
        d.given_at
    FROM distributions d
    LEFT JOIN refugees r ON d.refugee_id = r.id
    LEFT JOIN camps c ON d.camp_id = c.camp_id
    LEFT JOIN food_items f ON d.food_item_id = f.id
    ORDER BY d.given_at DESC
";

$result = $conn->query($sql);

$distributions = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $distributions[] = [
            'distribution_id' => (int)$row['distribution_id'],
            'refugee_id' => $row['refugee_id'],
            'refugee_name' => $row['refugee_name'],
            'camp_id' => (int)$row['camp_id'],
            'camp_name' => $row['camp_name'],
            'food_item_id' => (int)$row['food_item_id'],
            'food_name' => $row['food_name'],
            'unit' => $row['unit'],
            'quantity' => (int)$row['quantity'],
            'given_at' => $row['given_at']
        ];
    }
}

http_response_code(200);
echo json_encode(['distributions' => $distributions]);

$conn->close();
?>
