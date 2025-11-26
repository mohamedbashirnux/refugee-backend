<?php
// Enable CORS for API access
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS"); // Allow POST for adding, OPTIONS for preflight
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../connection/conn.php'; // Adjust path as per your file structure

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Check for JSON decoding errors
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400); // Bad Request
        echo json_encode(["error" => "Invalid JSON data: " . json_last_error_msg()]);
        exit();
    }

    // Validate if all required fields are present for food_items table
    if (
        !isset($data['name']) ||
        !isset($data['unit'])
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'Required fields (name, unit) are missing.']);
        exit();
    }

    $name = $data['name'];
    $unit = $data['unit'];
    // 'expiry_date' is not in the new food_items table structure, so it's removed.
    // 'created_at' defaults to CURRENT_TIMESTAMP, so it's not provided by the user.

    try {
        // Prepare the SQL INSERT statement for the 'food_items' table
        // 'id' is AUTO_INCREMENT, so we don't include it in the INSERT list
        $stmt = $conn->prepare("INSERT INTO food_items (name, unit) VALUES (?, ?)");

        // Check if the statement preparation was successful
        if (!$stmt) {
            throw new Exception("SQL statement preparation failed: " . $conn->error);
        }

        // Bind parameters to the prepared statement
        // 'ss' -> s: string, s: string (for name, unit)
        $stmt->bind_param("ss", $name, $unit);

        // Execute the prepared statement
        if ($stmt->execute()) {
            http_response_code(201); // Created
            echo json_encode([
                "message" => "Food item added successfully.",
                "item_id" => $conn->insert_id // Get the auto-generated ID of the new food item
            ]);
        } else {
            http_response_code(500); // Internal Server Error
            echo json_encode(['error' => 'Failed to add food item: ' . $stmt->error]);
        }
        $stmt->close();

    } catch (Exception $e) {
        // Catch any exceptions (e.g., database connection error, SQL error)
        http_response_code(500); // Internal Server Error
        echo json_encode(["error" => "Database error: " . $e->getMessage()]);
    } finally {
        // Close the database connection in all cases
        if (isset($conn)) {
            $conn->close();
        }
    }
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Invalid request method. Only POST is allowed.']);
}
?>
