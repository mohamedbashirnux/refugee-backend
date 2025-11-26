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

    if (!isset($data['id']) || !isset($data['full_name']) || !isset($data['gender']) || !isset($data['age'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID, full name, gender, and age are required']);
        exit();
    }

    $id = $data['id'];
    $full_name = $data['full_name'];
    $gender = $data['gender'];
    $age = $data['age'];

    if (!in_array($gender, ['male', 'female'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid gender value']);
        exit();
    }

    if (!is_numeric($age) || $age < 0 || $age > 120) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid age value']);
        exit();
    }

    $stmt = $conn->prepare("UPDATE refugees SET full_name = ?, gender = ?, age = ? WHERE id = ?");
    $stmt->bind_param("ssis", $full_name, $gender, $age, $id);

    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(['message' => 'Refugee updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update refugee: ' . $stmt->error]);
    }

    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method']);
}

$conn->close();
?>
