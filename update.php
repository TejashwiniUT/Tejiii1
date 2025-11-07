<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle update request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$response = ['success' => false, 'message' => ''];

try {
    // Get user index and updated data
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
    
    // Get updated user data
    $updatedData = json_decode($_POST['userData'], true);
    
    if (!$updatedData) {
        echo json_encode(['success' => false, 'message' => 'Invalid user data']);
        exit;
    }
    
    // Preserve ID and other important fields
    $updatedData['id'] = $users[$userIndex]['id'];
    $updatedData['registrationDate'] = $users[$userIndex]['registrationDate'];
    if (isset($users[$userIndex]['profileImage'])) {
        $updatedData['profileImage'] = $users[$userIndex]['profileImage'];
    }
    if (isset($users[$userIndex]['supportingFile'])) {
        $updatedData['supportingFile'] = $users[$userIndex]['supportingFile'];
    }
    
    // Update user data
    $users[$userIndex] = array_merge($users[$userIndex], $updatedData);
    $users[$userIndex]['updatedDate'] = date('Y-m-d H:i:s');
    
    // Save to JSON file
    if (file_put_contents($dataFile, json_encode($users, JSON_PRETTY_PRINT))) {
        $response = [
            'success' => true,
            'message' => 'User updated successfully',
            'user' => $users[$userId]
        ];
    } else {
        $response = ['success' => false, 'message' => 'Failed to update data'];
    }
    
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
}

echo json_encode($response);
?>

