<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once '../connection/conn.php';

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

$id = $data['id'] ?? null;
$new_quantity = $data['quantity'] ?? null;

if (!$id || !$new_quantity) {
    http_response_code(400);
    echo json_encode(["error" => "Fields (id, quantity) are required"]);
    exit;
}

try {
    $conn->begin_transaction();

    // Get existing distribution
    $stmt = $conn->prepare("SELECT * FROM distributions WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Distribution not found");
    }

    $dist = $result->fetch_assoc();
    $old_quantity = $dist['quantity'];
    $refugee_id = $dist['refugee_id'];
    $camp_id = $dist['camp_id'];
    $food_item_id = $dist['food_item_id'];

    // Calculate quantity difference
    $difference = $new_quantity - $old_quantity;

    // Check if enough stock exists (if increasing)
    if ($difference > 0) {
        $stockCheck = $conn->prepare("SELECT quantity FROM stock WHERE camp_id = ? AND food_item_id = ?");
        $stockCheck->bind_param("ii", $camp_id, $food_item_id);
        $stockCheck->execute();
        $stockRes = $stockCheck->get_result()->fetch_assoc();
        $stockCheck->close();

        if ($stockRes['quantity'] < $difference) {
            throw new Exception("Not enough stock to increase quantity.");
        }
    }

    // Update distribution quantity
    $updateDist = $conn->prepare("UPDATE distributions SET quantity = ? WHERE id = ?");
    $updateDist->bind_param("ii", $new_quantity, $id);
    $updateDist->execute();
    $updateDist->close();

    // Update stock
    $updateStock = $conn->prepare("UPDATE stock SET quantity = quantity - ? WHERE camp_id = ? AND food_item_id = ?");
    $updateStock->bind_param("iii", $difference, $camp_id, $food_item_id);
    $updateStock->execute();
    $updateStock->close();

    $conn->commit();
    http_response_code(200);
    echo json_encode(["message" => "Distribution updated and stock adjusted"]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    $conn->close();
}
?>
