<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../connection/conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON data: " . json_last_error_msg()]);
        exit();
    }

    if (!isset($data['id']) || !isset($data['name']) || !isset($data['unit'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Required fields (id, name, unit) are missing.']);
        exit();
    }

    $id = $data['id'];
    $name = $data['name'];
    $unit = $data['unit'];

    $stmt = $conn->prepare("UPDATE food_items SET name = ?, unit = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $unit, $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            http_response_code(200);
            echo json_encode(["message" => "Food item updated successfully."]);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Food item not found or no changes made."]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to update food item: " . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method. Only PUT allowed.']);
}
?>
