<?php
// Enable CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once '../connection/conn.php';

// Get JSON input
$input = file_get_contents("php://input");
if (!$input) {
    http_response_code(400);
    echo json_encode(["error" => "No input data received"]);
    exit;
}

$data = json_decode($input, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid JSON: " . json_last_error_msg()]);
    exit;
}

// Extract data
$refugee_id = $data['refugee_id'] ?? '';
$camp_id = $data['camp_id'] ?? '';
$food_item_id = $data['food_item_id'] ?? '';
$quantity = $data['quantity'] ?? '';

// Validate
if (empty($refugee_id) || empty($camp_id) || empty($food_item_id) || empty($quantity)) {
    http_response_code(400);
    echo json_encode(["error" => "All fields are required"]);
    exit;
}

try {
    // Start transaction
    $conn->begin_transaction();

    // Check if enough stock exists
    $checkStock = $conn->prepare("SELECT quantity FROM stock WHERE camp_id = ? AND food_item_id = ?");
    $checkStock->bind_param("ii", $camp_id, $food_item_id);
    $checkStock->execute();
    $result = $checkStock->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("No stock found for this camp and food item");
    }

    $stock = $result->fetch_assoc();
    if ($stock['quantity'] < $quantity) {
        throw new Exception("Not enough stock available. Current stock: " . $stock['quantity']);
    }
    $checkStock->close();

    // Insert into distributions table
    $insertDist = $conn->prepare("
        INSERT INTO distributions (refugee_id, camp_id, food_item_id, quantity)
        VALUES (?, ?, ?, ?)
    ");
    $insertDist->bind_param("siii", $refugee_id, $camp_id, $food_item_id, $quantity);
    $insertDist->execute();
    $insertDist->close();

    // Update stock
    $updateStock = $conn->prepare("
        UPDATE stock SET quantity = quantity - ?
        WHERE camp_id = ? AND food_item_id = ?
    ");
    $updateStock->bind_param("iii", $quantity, $camp_id, $food_item_id);
    $updateStock->execute();
    $updateStock->close();

    // Commit transaction
    $conn->commit();

    http_response_code(201);
    echo json_encode(["message" => "Food successfully distributed and stock updated"]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    $conn->close();
}
?>
