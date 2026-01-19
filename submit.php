<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

try {
    // Sanitize and validate input
    $account_id = trim($_POST['account_id'] ?? '');
    $level = filter_input(INPUT_POST, 'level', FILTER_VALIDATE_INT);
    $combat_power = filter_input(INPUT_POST, 'combat_power', FILTER_VALIDATE_INT);
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $kinah_earned = filter_input(INPUT_POST, 'kinah_earned', FILTER_VALIDATE_INT);
    $note = trim($_POST['note'] ?? '');

    // Validation
    if (empty($account_id) || $level === false || $combat_power === false || 
        empty($start_time) || empty($end_time) || $kinah_earned === false) {
        throw new Exception('Please fill in all required fields correctly.');
    }

    if ($level < 1 || $level > 100) {
        throw new Exception('Level must be between 1 and 100.');
    }

    if ($combat_power < 1) {
        throw new Exception('Combat power must be greater than 0.');
    }

    if ($kinah_earned < 0) {
        throw new Exception('Kinah earned cannot be negative.');
    }

    // Calculate time played in hours
    $time_played = calculateHours($start_time, $end_time);
    
    if ($time_played <= 0) {
        throw new Exception('End time must be after start time.');
    }

    // Handle screenshot upload
    $screenshot_path = null;
    if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['screenshot'];
        
        // Validate file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, ALLOWED_TYPES)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and WebP images are allowed.');
        }
        
        // Validate file size
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File size exceeds 5MB limit.');
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('farming_', true) . '.' . $extension;
        $destination = UPLOAD_DIR . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception('Failed to upload screenshot.');
        }
        
        $screenshot_path = 'uploads/' . $filename;
    }

    // Insert into database using prepared statement
    $conn = getDBConnection();
    
    $sql = "INSERT INTO farming_reports 
            (account_id, level, combat_power, start_time, end_time, kinah_earned, 
             time_played, note, screenshot_path) 
            VALUES 
            (:account_id, :level, :combat_power, :start_time, :end_time, :kinah_earned, 
             :time_played, :note, :screenshot_path)";
    
    $stmt = $conn->prepare($sql);
    
    $stmt->execute([
        ':account_id' => $account_id,
        ':level' => $level,
        ':combat_power' => $combat_power,
        ':start_time' => $start_time,
        ':end_time' => $end_time,
        ':kinah_earned' => $kinah_earned,
        ':time_played' => $time_played,
        ':note' => $note,
        ':screenshot_path' => $screenshot_path
    ]);
    
    $_SESSION['success'] = 'Report submitted successfully! Kinah/Hour: ' . 
                          number_format($kinah_earned / $time_played, 0) . ' K/h';
    
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    
    // Clean up uploaded file if database insert failed
    if (isset($screenshot_path) && file_exists($destination)) {
        unlink($destination);
    }
}

header('Location: index.php');
exit;
?>