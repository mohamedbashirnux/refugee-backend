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

// Fetch admins with role (excluding password)
$sql = "SELECT id, username, role FROM admins";
$result = $conn->query($sql);

$admins = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $admins[] = [
            'admin_id' => (int)$row['id'],
            'username_name' => $row['username'],
            'role' => $row['role'] // <-- include role here
        ];
    }
}

http_response_code(200);
echo json_encode(['admins' => $admins]);

$conn->close();
?>
