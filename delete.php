<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$response = ['success' => false, 'message' => ''];

try {
    // Get user index
    $userIndex = isset($_POST['userId']) ? intval($_POST['userId']) : -1;
    
    if ($userIndex < 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }
    
    // Read existing data
    $dataFile = 'data.json';
    $users = [];
    
    if (file_exists($dataFile)) {
        $jsonData = file_get_contents($dataFile);
        $users = json_decode($jsonData, true);
        if (!is_array($users)) {
            $users = [];
        }
    }
    
    // Check if user exists
    if (!isset($users[$userIndex])) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Delete user files if they exist
    $user = $users[$userIndex];
    
    if (isset($user['profileImage']) && !empty($user['profileImage'])) {
        $imagePath = 'uploads/images/' . $user['profileImage'];
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }
    }
    
    if (isset($user['supportingFile']) && !empty($user['supportingFile'])) {
        $filePath = 'uploads/files/' . $user['supportingFile'];
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }
    
    // Remove user from array
    array_splice($users, $userId, 1);
    
    // Save to JSON file
    if (file_put_contents($dataFile, json_encode($users, JSON_PRETTY_PRINT))) {
        $response = [
            'success' => true,
            'message' => 'User deleted successfully'
        ];
    } else {
        $response = ['success' => false, 'message' => 'Failed to delete data'];
    }
    
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
}

echo json_encode($response);
?>

