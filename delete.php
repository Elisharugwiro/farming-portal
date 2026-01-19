<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

try {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    
    // Validate input
    if ($id === false || $id <= 0) {
        throw new Exception('Invalid report ID');
    }
    
    $conn = getDBConnection();
    
    // Get all screenshot paths before deleting
    $stmt = $conn->prepare("SELECT screenshot_path, screenshot_path_2, screenshot_path_3, screenshot_path_4, screenshot_path_5 FROM farming_reports WHERE id = ?");
    $stmt->execute([$id]);
    $report = $stmt->fetch();
    
    if (!$report) {
        throw new Exception('Report not found');
    }
    
    // Delete from database
    $stmt = $conn->prepare("DELETE FROM farming_reports WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() > 0) {
        // Delete all screenshot files if they exist
        $screenshot_paths = [
            $report['screenshot_path'],
            $report['screenshot_path_2'],
            $report['screenshot_path_3'],
            $report['screenshot_path_4'],
            $report['screenshot_path_5']
        ];
        
        foreach ($screenshot_paths as $path) {
            if ($path && file_exists($path)) {
                unlink($path);
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Report deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete report');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>