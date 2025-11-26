<?php
// Enable CORS for API access
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../connection/conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Check for JSON decoding errors
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON data: " . json_last_error_msg()]);
        exit();
    }

    // Validate required fields
    if (!isset($data['donation_id']) || !isset($data['status'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Required fields (donation_id, status) are missing.']);
        exit();
    }

    // Convert donation_id to integer
    $donation_id = intval($data['donation_id']);
    $status = $data['status'];

    // Validate status value
    $valid_statuses = ['pending', 'approved', 'rejected'];
    if (!in_array($status, $valid_statuses)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid status value. Must be one of: ' . implode(', ', $valid_statuses)]);
        exit();
    }

    try {
        // Start transaction
        $conn->begin_transaction();

        // First, get the donation details and check if it's pending
        $stmt = $conn->prepare("SELECT food_item_id, quantity, camp_id, status FROM donations WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare donation select statement: " . $conn->error);
        }
        $stmt->bind_param("i", $donation_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $donation = $result->fetch_assoc();
        $stmt->close();

        if (!$donation) {
            throw new Exception("Donation not found");
        }

        // Check if donation is already approved or rejected
        if ($donation['status'] !== 'pending') {
            throw new Exception("Can only approve or reject pending donations");
        }

        // If status is being changed to approved, update the stock
        if ($status === 'approved') {
            // Validate camp_id is not null
            if (!$donation['camp_id']) {
                throw new Exception("Cannot approve donation without a camp assigned");
            }

            // Check if stock exists for this camp and food item
            $stmt = $conn->prepare("SELECT id, quantity FROM stock WHERE camp_id = ? AND food_item_id = ?");
            if (!$stmt) {
                throw new Exception("Failed to prepare stock select statement: " . $conn->error);
            }
            $stmt->bind_param("ii", $donation['camp_id'], $donation['food_item_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $stock = $result->fetch_assoc();
            $stmt->close();

            if ($stock) {
                // Update existing stock
                $stmt = $conn->prepare("UPDATE stock SET quantity = quantity + ? WHERE id = ?");
                if (!$stmt) {
                    throw new Exception("Failed to prepare stock update statement: " . $conn->error);
                }
                $stmt->bind_param("ii", $donation['quantity'], $stock['id']);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to update stock: " . $stmt->error);
                }
                $stmt->close();
            } else {
                // Insert new stock record
                $stmt = $conn->prepare("INSERT INTO stock (camp_id, food_item_id, quantity) VALUES (?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Failed to prepare stock insert statement: " . $conn->error);
                }
                $stmt->bind_param("iii", $donation['camp_id'], $donation['food_item_id'], $donation['quantity']);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert stock: " . $stmt->error);
                }
                $stmt->close();
            }
        }

        // Update donation status
        $stmt = $conn->prepare("UPDATE donations SET status = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare donation update statement: " . $conn->error);
        }
        $stmt->bind_param("si", $status, $donation_id);
        if (!$stmt->execute()) {
            throw new Exception("Failed to update donation status: " . $stmt->error);
        }
        $stmt->close();

        // Commit transaction
        $conn->commit();

        // Prepare response message based on status
        $message = $status === 'approved' 
            ? "Donation approved and stock updated successfully." 
            : "Donation status updated successfully.";

        http_response_code(200);
        echo json_encode([
            "message" => $message,
            "status" => $status,
            "stock_updated" => ($status === 'approved'),
            "donation_id" => $donation_id,
            "quantity" => $donation['quantity'],
            "camp_id" => $donation['camp_id'],
            "food_item_id" => $donation['food_item_id']
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        if (isset($conn)) {
            $conn->rollback();
        }
        http_response_code(500);
        echo json_encode([
            "error" => "Database error: " . $e->getMessage(),
            "donation_id" => $donation_id,
            "status" => $status,
            "debug_info" => [
                "donation_data" => $donation ?? null,
                "stock_data" => $stock ?? null
            ]
        ]);
    } finally {
        if (isset($conn)) {
            $conn->close();
        }
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method. Only POST is allowed.']);
} 