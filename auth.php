<?php
require __DIR__ . '/vendor/autoload.php';
$secretKey = 'bc3f6e5f3b36a5a397e5c7916fc5dd7a26d98687a8be4363bcd860f01ca6ab5983f04dff0cacee4155c8672629063f5be363937eb4ac27ceb8354d3d7e5f9e459f8c81cff38833a042edc76ac324e48b6d46bb5e4996fab5afff816b4623876fcefffaac40b9da5ca37dbe6b120bac015657b7df54c7284714ad0ce1dd5f672afd42b80a1af09e5e8eaa995c9ce1b7a76535ad6a41399457e1fd606450451dd0e6cd37c45d85f9c8152778a9c47c7dc18b876e0429efce6f11277363b2a3826b49094c49fd95e1f0527173e01cadee7d3566def0435884bb0c9d8f0b284f6aba9f734ca4f5c32bda46ff3289265cdecc00f43e8441d42686811f66ef49dc0cd1';
use Firebase\JWT\JWT;
require_once 'accountMiddleware.php';

// Handle /auth routes
function handleAuthRoutes($method, $segments, $input): void
{
    $action = $segments[1] ?? '';
    switch ($method . ' ' . $action) {
        case 'POST login':
            handleLogin($input);
            break;
        case 'POST register':
            handleRegister($input);
            break;
        default:
            http_response_code(404);
            echo json_encode(["message" => "Auth endpoint not found"]);
    }
}

// Handle Registration
function handleRegister($input): void
{
    global $pdo;
    require_once 'logHelper.php';
    $user = authenticateUser();
    // Check if the user has the "admin" role
    if (!isAdmin($user)) {
        http_response_code(401);
        echo json_encode(["message" => "Access denied: Admin role required"]);
        return;
    }
    $phone = $input['phone'] ?? null;
    $name = $input['name'] ?? null;
    $password = $input['password'] ?? null;
    $email = $input['email'] ?? null;

    if (!$phone || !$name || !$password) {
        http_response_code(400);
        echo json_encode(["message" => "All fields are required"]);
        return;
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (phone, name, password, email, role, isActivated) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$phone, $name, $hashedPassword, $email, json_encode(['user']), 1]);
        $aktivitas = "Akun $name dengan nomor HP $phone telah dibuat";
        $stmt = $pdo->prepare("INSERT INTO user_logs (tgl, jam, user, aktivitas, link) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([getDateForLog(),getTimeForLog(), $user['name'], $aktivitas, null]);
        http_response_code(201);
        echo json_encode(["message" => "User registered successfully"]);
    } catch (PDOException $e) {
        http_response_code(400);
        echo json_encode(["message" => "Registration failed: " . $e->getMessage()]);
    }
}
// Handle Login
function handleLogin($input): void
{
    try {
        global $pdo, $secretKey;

        $phone = $input['phone'] ?? null;
        $password = $input['password'] ?? null;

        if (!$phone || !$password) {
            http_response_code(400);
            echo json_encode(["message" => "Phone and password are required"]);
            return;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $payload = [
                'userId' => $user['id'],
            ];

            $jwt = JWT::encode($payload, $secretKey, 'HS256');
            echo json_encode(["token" => $jwt]);
        } else {
            http_response_code(401);
            echo json_encode(["message" => "Invalid credentials"]);
        }
    }
    catch (PDOException $e) {
    http_response_code(400);
    echo json_encode(["message" => "Login failed: " . $e->getMessage()]);
}
}



