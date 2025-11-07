<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Detect oversized POST (when post_max_size is exceeded, $_POST and $_FILES are empty)
if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
    $postMax = ini_get('post_max_size');
    $uploadMax = ini_get('upload_max_filesize');
    echo json_encode([
        'success' => false,
        'message' => 'Request too large. Reduce file size or increase PHP limits (post_max_size=' . $postMax . ', upload_max_filesize=' . $uploadMax . ')'
    ]);
    exit;
}

// Create uploads directories if they don't exist
$imagesDir = 'uploads/images/';
$filesDir = 'uploads/files/';

if (!file_exists($imagesDir)) {
    mkdir($imagesDir, 0777, true);
}

if (!file_exists($filesDir)) {
    mkdir($filesDir, 0777, true);
}

// Initialize response
$response = ['success' => false, 'message' => ''];

try {
    // Get form data
    $userData = [];
    
    // Personal Information
    $userData['firstName'] = isset($_POST['firstName']) ? trim($_POST['firstName']) : '';
    $userData['lastName'] = isset($_POST['lastName']) ? trim($_POST['lastName']) : '';
    $userData['middleName'] = isset($_POST['middleName']) ? trim($_POST['middleName']) : '';
    $userData['gender'] = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $userData['dob'] = isset($_POST['dob']) ? trim($_POST['dob']) : '';
    $userData['age'] = isset($_POST['age']) ? trim($_POST['age']) : '';
    $userData['email'] = isset($_POST['email']) ? trim($_POST['email']) : '';
    $userData['phone'] = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $userData['alternatePhone'] = isset($_POST['alternatePhone']) ? trim($_POST['alternatePhone']) : '';
    $userData['nationality'] = isset($_POST['nationality']) ? trim($_POST['nationality']) : '';
    $userData['address'] = isset($_POST['address']) ? trim($_POST['address']) : '';
    $userData['city'] = isset($_POST['city']) ? trim($_POST['city']) : '';
    $userData['state'] = isset($_POST['state']) ? trim($_POST['state']) : '';
    $userData['zipCode'] = isset($_POST['zipCode']) ? trim($_POST['zipCode']) : '';
    $userData['country'] = isset($_POST['country']) ? trim($_POST['country']) : '';
    
    // Educational Information
    $userData['highestEducation'] = isset($_POST['highestEducation']) ? trim($_POST['highestEducation']) : '';
    $userData['institution'] = isset($_POST['institution']) ? trim($_POST['institution']) : '';
    $userData['graduationYear'] = isset($_POST['graduationYear']) ? trim($_POST['graduationYear']) : '';
    $userData['fieldOfStudy'] = isset($_POST['fieldOfStudy']) ? trim($_POST['fieldOfStudy']) : '';
    $userData['gpa'] = isset($_POST['gpa']) ? trim($_POST['gpa']) : '';
    $userData['certifications'] = isset($_POST['certifications']) ? trim($_POST['certifications']) : '';
    
    // Professional & Skills
    $userData['occupation'] = isset($_POST['occupation']) ? trim($_POST['occupation']) : '';
    $userData['experience'] = isset($_POST['experience']) ? trim($_POST['experience']) : '';
    $userData['skills'] = isset($_POST['skills']) ? trim($_POST['skills']) : '';
    $userData['hobbies'] = isset($_POST['hobbies']) ? trim($_POST['hobbies']) : '';
    $userData['interests'] = isset($_POST['interests']) ? trim($_POST['interests']) : '';
    $userData['languages'] = isset($_POST['languages']) ? trim($_POST['languages']) : '';
    
    // Account Security
    $userData['password'] = isset($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : '';
    
    // Validate required fields
    $requiredFields = ['firstName', 'lastName', 'email', 'phone', 'gender', 'dob', 'address', 'city', 'state', 'zipCode', 'country', 'nationality', 'highestEducation'];
    foreach ($requiredFields as $field) {
        // Check if field exists and is not empty after trimming
        if (!isset($userData[$field]) || trim($userData[$field]) === '') {
            $fieldName = ucfirst(str_replace(['_', 'Id'], [' ', ' ID'], $field));
            echo json_encode(['success' => false, 'message' => $fieldName . ' is required']);
            exit;
        }
    }
    
    // Handle file uploads
    $profileImageName = '';
    $supportingFileName = '';
    
    // Upload profile image
    if (isset($_FILES['profileImage']) && $_FILES['profileImage']['error'] === UPLOAD_ERR_OK) {
        $profileImage = $_FILES['profileImage'];
        $allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $maxImageSize = 5 * 1024 * 1024; // 5MB
        
        if (in_array($profileImage['type'], $allowedImageTypes) && $profileImage['size'] <= $maxImageSize) {
            $fileExtension = pathinfo($profileImage['name'], PATHINFO_EXTENSION);
            $profileImageName = uniqid('profile_', true) . '.' . $fileExtension;
            $targetPath = $imagesDir . $profileImageName;
            
            if (!move_uploaded_file($profileImage['tmp_name'], $targetPath)) {
                echo json_encode(['success' => false, 'message' => 'Failed to upload profile image']);
                exit;
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid profile image file']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Profile image is required']);
        exit;
    }
    
    // Upload supporting file (optional)
    if (isset($_FILES['supportingFile']) && $_FILES['supportingFile']['error'] === UPLOAD_ERR_OK) {
        $supportingFile = $_FILES['supportingFile'];
        $allowedFileTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $maxFileSize = 10 * 1024 * 1024; // 10MB
        
        if (in_array($supportingFile['type'], $allowedFileTypes) && $supportingFile['size'] <= $maxFileSize) {
            $fileExtension = pathinfo($supportingFile['name'], PATHINFO_EXTENSION);
            $supportingFileName = uniqid('file_', true) . '.' . $fileExtension;
            $targetPath = $filesDir . $supportingFileName;
            
            if (!move_uploaded_file($supportingFile['tmp_name'], $targetPath)) {
                // Don't fail if supporting file fails, just log it
                $supportingFileName = '';
            }
        }
    }
    
    $userData['profileImage'] = $profileImageName;
    $userData['supportingFile'] = $supportingFileName;
    $userData['registrationDate'] = date('Y-m-d H:i:s');
    $userData['id'] = uniqid('user_', true);
    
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
    
    // Add new user
    $users[] = $userData;
    
    // Save to JSON file
    if (file_put_contents($dataFile, json_encode($users, JSON_PRETTY_PRINT))) {
        $response = [
            'success' => true,
            'message' => 'User registered successfully',
            'user' => $userData
        ];
    } else {
        $response = ['success' => false, 'message' => 'Failed to save data'];
    }
    
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
}

echo json_encode($response);
?>

