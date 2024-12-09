<?php
require __DIR__ . '/vendor/autoload.php';
$secretKey = 'bc3f6e5f3b36a5a397e5c7916fc5dd7a26d98687a8be4363bcd860f01ca6ab5983f04dff0cacee4155c8672629063f5be363937eb4ac27ceb8354d3d7e5f9e459f8c81cff38833a042edc76ac324e48b6d46bb5e4996fab5afff816b4623876fcefffaac40b9da5ca37dbe6b120bac015657b7df54c7284714ad0ce1dd5f672afd42b80a1af09e5e8eaa995c9ce1b7a76535ad6a41399457e1fd606450451dd0e6cd37c45d85f9c8152778a9c47c7dc18b876e0429efce6f11277363b2a3826b49094c49fd95e1f0527173e01cadee7d3566def0435884bb0c9d8f0b284f6aba9f734ca4f5c32bda46ff3289265cdecc00f43e8441d42686811f66ef49dc0cd1';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
function isAdmin($user): bool
{
    return in_array("admin", json_decode($user['role']));
}
function handleDecodeToken(): void
{
    global $pdo, $secretKey;
    // Get the Authorization header
    $headers = apache_request_headers();
    if (!isset($headers['Authorization'])) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => "Authorization header not found"]]);
        exit;
    }
    // Extract the JWT token from the Authorization header
    $authHeader = $headers['Authorization'];
    $token = str_replace('Bearer ', '', $authHeader);
    try {
        // Decode the JWT token
        $decoded = JWT::decode($token, new Key($secretKey, 'HS256'));
        $userId = $decoded->userId;

        // Query the database to check if the user exists and is active
        $stmt = $pdo->prepare("SELECT name, phone, role FROM users WHERE id = ? AND isActivated = 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(["meta"=> ["code"=> 404,"message" => "User not found or inactive"]]);
            exit;
        }
        $user['role'] = json_decode($user['role'], true);
        echo json_encode($user);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => "Invalid token: " . $e->getMessage()]]);
        exit;
    }
}
function authenticateUser() {
    global $pdo, $secretKey;

    // Get the Authorization header
    $headers = apache_request_headers();
    if (!isset($headers['Authorization'])) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => "Authorization header not found"]]);
        exit;
    }

    // Extract the JWT token from the Authorization header
    $authHeader = $headers['Authorization'];
    $token = str_replace('Bearer ', '', $authHeader);

    try {
        // Decode the JWT token
        $decoded = JWT::decode($token, new Key($secretKey, 'HS256'));
        $userId = $decoded->userId;

        // Query the database to check if the user exists and is active
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND isActivated = 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(["meta"=> ["code"=> 404,"message" => "User not found or inactive"]]);
            exit;
        }

        // Return the user data
        return $user;
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => "Invalid token: " . $e->getMessage()]]);
        exit;
    }
}
