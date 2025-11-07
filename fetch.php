<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Read and return all users
$dataFile = 'data.json';
$users = [];

if (file_exists($dataFile)) {
    $jsonData = file_get_contents($dataFile);
    $users = json_decode($jsonData, true);
    if (!is_array($users)) {
        $users = [];
    }
} else {
    // Create empty data.json if it doesn't exist
    file_put_contents($dataFile, json_encode([]));
}

echo json_encode($users);
?>

