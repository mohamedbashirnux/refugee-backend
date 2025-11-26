<?php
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
    if (!isset($data['donor_id']) || !isset($data['food_item_id']) || !isset($data['quantity'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Required fields (donor_id, food_item_id, quantity) are missing.']);
        exit();
    }

    $donor_id = $data['donor_id'];
    $food_item_id = $data['food_item_id'];
    $quantity = $data['quantity'];
    $camp_id = $data['camp_id'] ?? null; // Optional camp_id
    $status = 'pending'; // Default status is pending

    try {
        // Prepare the SQL INSERT statement
        $stmt = $conn->prepare("INSERT INTO donations (donor_id, food_item_id, quantity, camp_id, status) VALUES (?, ?, ?, ?, ?)");

        if (!$stmt) {
            throw new Exception("SQL statement preparation failed: " . $conn->error);
        }

        // Bind parameters
        $stmt->bind_param("iiiis", $donor_id, $food_item_id, $quantity, $camp_id, $status);

        // Execute the prepared statement
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode([
                "message" => "Donation added successfully and is pending approval.",
                "donation_id" => $conn->insert_id,
                "status" => $status
            ]);
        } else {
            throw new Exception("Failed to add donation: " . $stmt->error);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["error" => "Database error: " . $e->getMessage()]);
    } finally {
        if (isset($conn)) {
            $conn->close();
        }
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method. Only POST is allowed.']);
}
?>