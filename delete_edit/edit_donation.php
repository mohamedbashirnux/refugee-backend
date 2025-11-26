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

    // Required fields
    if (!isset($data['id']) || !isset($data['donor_id']) || !isset($data['food_item_id']) || !isset($data['quantity'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Fields (id, donor_id, food_item_id, quantity) are required.']);
        exit();
    }

    $id = $data['id'];
    $donor_id = $data['donor_id'];
    $food_item_id = $data['food_item_id'];
    $quantity = $data['quantity'];
    $camp_id = $data['camp_id'] ?? null;

    // Update statement WITHOUT status
    $stmt = $conn->prepare("UPDATE donations SET donor_id = ?, food_item_id = ?, quantity = ?, camp_id = ? WHERE id = ?");
    $stmt->bind_param("iiiis", $donor_id, $food_item_id, $quantity, $camp_id, $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            http_response_code(200);
            echo json_encode(["message" => "Donation updated successfully (status unchanged)."]);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Donation not found or no changes made."]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to update donation: " . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method. Only PUT allowed.']);
}
?>
