<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../connection/conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id']) || !isset($data['full_name']) || !isset($data['gender']) || !isset($data['age']) || !isset($data['camp_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'All fields are required']);
        exit();
    }

    $id = $data['id'];
    $full_name = $data['full_name'];
    $gender = $data['gender'];
    $age = $data['age'];
    $camp_id = $data['camp_id'];

    // Validate gender
    if (!in_array($gender, ['male', 'female'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid gender value']);
        exit();
    }

    // Validate age
    if (!is_numeric($age) || $age < 0 || $age > 120) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid age value']);
        exit();
    }

    // Check if ID already exists
    $check_id = $conn->prepare("SELECT id FROM refugees WHERE id = ?");
    $check_id->bind_param("s", $id);
    $check_id->execute();
    if ($check_id->get_result()->num_rows > 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID already exists']);
        exit();
    }
    $check_id->close();

    // Get camp name and check capacity
    $camp_stmt = $conn->prepare("SELECT camp_name, capacity FROM camps WHERE camp_id = ?");
    $camp_stmt->bind_param("i", $camp_id);
    $camp_stmt->execute();
    $camp_result = $camp_stmt->get_result();
    
    if ($camp_result->num_rows === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Camp does not exist']);
        exit();
    }
    
    $camp_data = $camp_result->fetch_assoc();
    $camp_name = $camp_data['camp_name'];
    
    // Check camp capacity
    $count_stmt = $conn->prepare("SELECT COUNT(*) as current_occupants FROM refugees WHERE camp_id = ?");
    $count_stmt->bind_param("i", $camp_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $count_data = $count_result->fetch_assoc();
    
    if ($count_data['current_occupants'] >= $camp_data['capacity']) {
        http_response_code(400);
        echo json_encode(['error' => 'Camp is at full capacity']);
        exit();
    }
    
    $camp_stmt->close();
    $count_stmt->close();

    // Insert new refugee
    $stmt = $conn->prepare("
        INSERT INTO refugees (id, full_name, gender, age, camp_id, camp_name) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param("sssiis", $id, $full_name, $gender, $age, $camp_id, $camp_name);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            'message' => 'Refugee added successfully',
            'refugee_id' => $id,
            'camp_name' => $camp_name
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to add refugee: ' . $stmt->error]);
    }
    
    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method']);
}

$conn->close();
?> 