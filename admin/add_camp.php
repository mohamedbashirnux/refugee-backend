<?php
// Enable CORS for API access
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow requests from any origin
header('Access-Control-Allow-Methods: POST, OPTIONS'); // Allow POST and OPTIONS methods
header('Access-Control-Allow-Headers: Content-Type'); // Allow Content-Type header

// Handle preflight OPTIONS request (important for some cross-origin requests)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204); // No Content
    exit;
}

// Include your database connection file
require_once '../connection/conn.php'; // Adjust path as per your file structure

// Get the raw POST data
$input = file_get_contents('php://input');

// Check if input data was received
if (!$input) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "No input data received."]);
    exit;
}

// Decode the JSON data from the request body
$data = json_decode($input, true);

// Check for JSON decoding errors
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Invalid JSON data: " . json_last_error_msg()]);
    exit;
}

// Extract camp details from the decoded data
// Use null coalescing operator (??) to provide default empty string if key is missing
$camp_name = $data['camp_name'] ?? '';
$location = $data['location'] ?? '';
$capacity = $data['capacity'] ?? null; // Capacity can be null if not provided, or check if it's an integer

// Validate required fields
if (empty($camp_name)) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Camp name is required."]);
    exit;
}

// Validate capacity if provided
if ($capacity !== null && (!is_numeric($capacity) || $capacity < 0)) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Capacity must be a non-negative number."]);
    exit;
}

try {
    // Prepare the SQL INSERT statement for the 'camps' table
    // It's good practice to check if the camp name already exists, similar to the admin username check.
    // However, for simplicity and based on your request, I'm directly inserting.
    // If you need a check for duplicate camp names, let me know.

    $stmt = $conn->prepare("INSERT INTO camps (camp_name, location, capacity) VALUES (?, ?, ?)");

    // Check if the statement preparation was successful
    if (!$stmt) {
        throw new Exception("SQL statement preparation failed: " . $conn->error);
    }

    // Bind parameters to the prepared statement
    // 'ssi' -> s: string, s: string, i: integer (for camp_name, location, capacity)
    $stmt->bind_param("ssi", $camp_name, $location, $capacity);

    // Execute the prepared statement
    if (!$stmt->execute()) {
        throw new Exception("Failed to execute SQL statement: " . $stmt->error);
    }

    // If execution is successful, return a success response
    http_response_code(201); // Created
    echo json_encode([
        "message" => "Camp added successfully.",
        "camp_id" => $conn->insert_id // Get the auto-generated ID of the new camp
    ]);

} catch (Exception $e) {
    // Catch any exceptions (e.g., database connection error, SQL error)
    http_response_code(500); // Internal Server Error
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
} finally {
    // Close the statement and database connection in all cases
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>
