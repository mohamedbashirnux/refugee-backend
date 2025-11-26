<?php
// Enable CORS for API access
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow requests from any origin
header('Access-Control-Allow-Methods: GET, OPTIONS'); // Allow GET and OPTIONS methods
header('Access-Control-Allow-Headers: Content-Type'); // Allow Content-Type header

// Handle preflight OPTIONS request (important for some cross-origin requests)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204); // No Content
    exit;
}

// Include your database connection file
require_once '../connection/conn.php'; // Adjust path as per your file structure

// Initialize an empty array to store camp data
$camps = [];

try {
    // Query to fetch all camps from the 'camps' table
    // Select all relevant columns: camp_id, camp_name, location, capacity
    $sql = "SELECT camp_id, camp_name, location, capacity FROM camps";
    $result = $conn->query($sql);

    // Check if the query execution was successful
    if ($result === FALSE) {
        throw new Exception("SQL query failed: " . $conn->error);
    }

    // Check if any rows were returned
    if ($result->num_rows > 0) {
        // Fetch each row and add it to the $camps array
        while ($row = $result->fetch_assoc()) {
            $camps[] = [
                'camp_id'   => (int)$row['camp_id'],   // Cast to integer
                'camp_name' => $row['camp_name'],
                'location'  => $row['location'],
                'capacity'  => (int)$row['capacity']    // Cast to integer
            ];
        }
    }

    // Set HTTP response code to 200 (OK)
    http_response_code(200);
    // Encode the camps array as JSON and output it
    echo json_encode(['camps' => $camps]);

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
?>
