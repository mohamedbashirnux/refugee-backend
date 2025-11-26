<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once '../connection/conn.php';

$input = file_get_contents("php://input");

if (!$input) {
    http_response_code(400);
    echo json_encode(["error" => "No input data received."]);
    exit;
}

$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid JSON data: " . json_last_error_msg()]);
    exit;
}

$camp_id = $data['camp_id'] ?? null;
$camp_name = $data['camp_name'] ?? '';
$location = $data['location'] ?? '';
$capacity = $data['capacity'] ?? null;

if (!$camp_id || !is_numeric($camp_id)) {
    http_response_code(400);
    echo json_encode(["error" => "Valid camp_id is required."]);
    exit;
}

if (empty($camp_name)) {
    http_response_code(400);
    echo json_encode(["error" => "Camp name is required."]);
    exit;
}

if ($capacity !== null && (!is_numeric($capacity) || $capacity < 0)) {
    http_response_code(400);
    echo json_encode(["error" => "Capacity must be a non-negative number."]);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE camps SET camp_name = ?, location = ?, capacity = ? WHERE camp_id = ?");
    if (!$stmt) {
        throw new Exception("SQL statement preparation failed: " . $conn->error);
    }

    $stmt->bind_param("ssii", $camp_name, $location, $capacity, $camp_id);

    if (!$stmt->execute()) {
        throw new Exception("Failed to execute SQL statement: " . $stmt->error);
    }

    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(["message" => "No camp was updated. Maybe camp_id not found."]);
    } else {
        http_response_code(200);
        echo json_encode(["message" => "Camp updated successfully."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>
