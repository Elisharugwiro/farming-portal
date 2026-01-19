<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

try {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $field = $_POST['field'] ?? '';
    $value = filter_input(INPUT_POST, 'value', FILTER_VALIDATE_INT);
    
    // Validate inputs
    if ($id === false || $id <= 0) {
        throw new Exception('Invalid report ID');
    }
    
    if (!in_array($field, ['paid', 'delivered'])) {
        throw new Exception('Invalid field');
    }
    
    if ($value !== 0 && $value !== 1) {
        throw new Exception('Invalid value');
    }
    
    // Update database
    $conn = getDBConnection();
    
    $sql = "UPDATE farming_reports SET {$field} = :value WHERE id = :id";
    $stmt = $conn->prepare($sql);
    
    $stmt->execute([
        ':value' => $value,
        ':id' => $id
    ]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully'
        ]);
    } else {
        throw new Exception('Report not found');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>