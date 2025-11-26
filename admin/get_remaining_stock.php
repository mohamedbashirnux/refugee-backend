<?php
// Prevent any HTML output before JSON
error_reporting(0);
ini_set('display_errors', 0);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

try {
    require_once '../connection/conn.php';

    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        throw new Exception('Database connection failed');
    }

    // Get camp_id from request if provided
    $camp_id = isset($_GET['camp_id']) ? $_GET['camp_id'] : null;
    
    $query = "
        SELECT 
            s.id,
            s.camp_id,
            c.camp_name,
            s.food_item_id,
            fi.food_name,
            fi.category,
            s.quantity,
            s.updated_at,
            CASE 
                WHEN s.quantity <= 10 THEN 'CRITICAL'
                WHEN s.quantity <= 25 THEN 'LOW'
                ELSE 'SUFFICIENT'
            END as stock_status
        FROM stock s
        JOIN camps c ON s.camp_id = c.camp_id
        JOIN food_items fi ON s.food_item_id = fi.id
    ";
    
    if ($camp_id) {
        $query .= " WHERE s.camp_id = :camp_id";
    }
    
    $query .= " ORDER BY c.camp_name, fi.food_name";
    
    $stmt = $db->prepare($query);
    
    if ($camp_id) {
        $stmt->bindParam(':camp_id', $camp_id);
    }
    
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary statistics
    $summary_query = "
        SELECT 
            COUNT(*) as total_items,
            SUM(CASE WHEN quantity <= 10 THEN 1 ELSE 0 END) as critical_items,
            SUM(CASE WHEN quantity <= 25 AND quantity > 10 THEN 1 ELSE 0 END) as low_items,
            SUM(CASE WHEN quantity > 25 THEN 1 ELSE 0 END) as sufficient_items
        FROM stock
    ";
    
    if ($camp_id) {
        $summary_query .= " WHERE camp_id = :camp_id";
    }
    
    $summary_stmt = $db->prepare($summary_query);
    
    if ($camp_id) {
        $summary_stmt->bindParam(':camp_id', $camp_id);
    }
    
    $summary_stmt->execute();
    $summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get camps for dropdown
    $camps_query = "SELECT camp_id, camp_name FROM camps ORDER BY camp_name";
    $camps_stmt = $db->prepare($camps_query);
    $camps_stmt->execute();
    $camps = $camps_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response = array(
        'status' => 'success',
        'data' => $result,
        'summary' => $summary,
        'camps' => $camps,
        'selected_camp_id' => $camp_id
    );
    
    echo json_encode($response);
    
} catch(PDOException $e) {
    $response = array(
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    );
    echo json_encode($response);
} catch(Exception $e) {
    $response = array(
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    );
    echo json_encode($response);
}
?>