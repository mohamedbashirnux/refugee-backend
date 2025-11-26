<?php
// Enable CORS for API access
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../connection/conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // Prepare the SQL SELECT statement
        $stmt = $conn->prepare("SELECT id, name, contact_info, donor_type FROM donors ORDER BY name ASC");
        
        if (!$stmt) {
            throw new Exception("SQL statement preparation failed: " . $conn->error);
        }

        // Execute the prepared statement
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $donors = [];
            
            while ($row = $result->fetch_assoc()) {
                $donors[] = $row;
            }
            
            echo json_encode([
                "status" => "success",
                "donors" => $donors
            ]);
        } else {
            throw new Exception("Failed to execute query: " . $stmt->error);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            "status" => "error",
            "message" => "Database error: " . $e->getMessage()
        ]);
    } finally {
        if (isset($conn)) {
            $conn->close();
        }
    }
} else {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method. Only GET is allowed."
    ]);
}
?> 