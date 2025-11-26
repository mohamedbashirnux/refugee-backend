<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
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

if (!$id) {
    http_response_code(400);
    echo json_encode(["error" => "Field (id) is required"]);
    exit;
}

try {
    $conn->begin_transaction();

    // Fetch distribution
    $stmt = $conn->prepare("SELECT * FROM distributions WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Distribution not found");
    }

    $dist = $result->fetch_assoc();
    $quantity = $dist['quantity'];
    $camp_id = $dist['camp_id'];
    $food_item_id = $dist['food_item_id'];

    // Delete distribution
    $delStmt = $conn->prepare("DELETE FROM distributions WHERE id = ?");
    $delStmt->bind_param("i", $id);
    $delStmt->execute();
    $delStmt->close();

    // Restore stock
    $restoreStock = $conn->prepare("UPDATE stock SET quantity = quantity + ? WHERE camp_id = ? AND food_item_id = ?");
    $restoreStock->bind_param("iii", $quantity, $camp_id, $food_item_id);
    $restoreStock->execute();
    $restoreStock->close();

    $conn->commit();
    http_response_code(200);
    echo json_encode(["message" => "Distribution deleted and stock restored"]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    $conn->close();
}
?>
