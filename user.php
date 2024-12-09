<?php
// Middleware to authenticate the user using JWT
require_once 'accountMiddleware.php';


// Handle /users routes
function handleUserRoutes($method, $segments, $input): void
{
    $action = $segments[1] ?? '';
    if ($action === '' && $method === 'GET') {
        handleReadAllUsers(); // GET /users
    }
    else {
        switch ($method) {
            case 'GET':
                if ($action === '') {
                    handleReadAllUsers(); // GET /users
                    break;
                }
                else if ($action === 'logs') {
                    handleGetLogs();
                    break;
                }

            case 'POST':
                if (is_numeric($action)){
                    handleUpdateUser($action,$input);
                }else{
                    handleRegister($input);
                }
                break;
            case 'PATCH':
                if ($action === 'activate'){
                    handleActivateUser($segments[2]);
                    break;
                }
                else if ($action === 'deactivate'){
                    handleDeactivateUser($segments[2]);
                    break;
                }
            case 'DELETE':
                if (is_numeric($action)){
                    handleDeleteUser($action);
                }
                break;
            default:
                http_response_code(404);
                echo json_encode(["message" => "User endpoint not found", "data"=>null]);
        }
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
        echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
        return;
    }
    $phone = $input['phone'] ?? null;
    $name = $input['name'] ?? null;
    $password = $input['password'] ?? null;
    $email = $input['email'] ?? null;

    if (!$phone || !$name || !$password) {
        http_response_code(400);
        echo json_encode(["message" => "All fields are required", "data"=>null]);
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
        echo json_encode(["message" => "User registered successfully", "data"=>null]);
    } catch (PDOException $e) {
        http_response_code(400);
        echo json_encode(["message" => "Registration failed: " . $e->getMessage(), "data"=>null]);
    }
}

function handleGetLogs(): void
{
    try {
        global $pdo;
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
            return;
        }
        $stmt = $pdo->query("SELECT * FROM user_logs");
        $logs = $stmt->fetchAll();
        // Decode JSON field 'link' for each log entry
        foreach ($logs as &$log) {
            $log['link'] = isset($log['link']) ? json_decode($log['link'], true) : null;
        }
        echo json_encode(["message"=> "success", "data"=>$logs]);
    }catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage(), "data"=>null]);
    }
}


function handleUpdateUser($userId, $input): void
{
    try {
        require_once 'logHelper.php';
        global $pdo;
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
            return;
        }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $temp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$temp) {
            echo json_encode(["message" => "User tidak ditemukan!", "data"=>null]);
            return;
        }
        $userDatas = $temp;

        $linkData = [];
        $updateFields = [];
        $params = [];
        foreach ($userDatas as $key => $oldValue) {
            if (array_key_exists($key, $input) && $input[$key] !== $oldValue) {
                if ($key = "password"){
                    $input[$key] = password_hash($input[$key], PASSWORD_BCRYPT);
                }
                $linkData[$key] = [$oldValue, $input[$key]] ?? null;
                $updateFields[] = "$key = ?";
                $params[] = $input[$key] ?? null;
            }
        }

        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(["message" => "No fields to update", "data"=>null]);
            return;
        }
        $params[] = $userId;
        $stmt = $pdo->prepare("UPDATE users SET " . implode(", ", $updateFields) . " WHERE id = ?");
        $stmt->execute($params);
        $name = $userDatas['name'];
        $logDatas = [getDateForLog(), getTimeForLog(), $user['name'], "MEMPERBARUI Akun: $name", json_encode($linkData)];
        makeLogUser($logDatas);
        echo json_encode(["message" => "User updated successfully", "data"=>null]);
    }catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage(), "data"=>null]);
    }
}

function makeLogUser($logDatas): void
{
    try {
        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO user_logs (tgl, jam, user, aktivitas, link) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute($logDatas);
    }catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage(), "data"=>null]);
    }
}

function handleDeleteUser($userId): void
{
    try {
        require_once 'logHelper.php';
        global $pdo;
        $user = authenticateUser();
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
            return;
        }
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $temp = $stmt->fetch(PDO::FETCH_ASSOC);
        $name = $temp['name'];
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        makeLogUser([getDateForLog(),getTimeForLog(), $user['name'], "MENGHAPUS Akun: $name", null]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(["message" => "User deleted successfully", "data"=>null]);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "User not found", "data"=>null]);
        }
    }
    catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage(), "data"=>null]);
    }
}
function handleActivateUser($userId): void
{
    try {
        require_once 'logHelper.php';
        global $pdo;
        $user = authenticateUser();
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
            return;
        }
        $stmt = $pdo->prepare("UPDATE users SET isActivated = 1 WHERE id = ?");
        $stmt->execute([$userId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(["message" => "User activated successfully", "data"=>null]);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "User not found", "data"=>null]);
        }
    }
    catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage(), "data"=>null]);
    }
}
function handleDeactivateUser($userId): void
{
    try {

        require_once 'logHelper.php';
        global $pdo;
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
            return;
        }
        $stmt = $pdo->prepare("UPDATE users SET isActivated = 0 WHERE id = ?");
        $stmt->execute([$userId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(["message" => "User deactivated successfully", "data"=>null]);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "User not found", "data"=>null]);
        }
    }
    catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage(), "data"=>null]);
    }
}
function handleReadAllUsers(): void
{
    try {
        global $pdo;
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required", "data"=>null]);
            return;
        }
        // Fetch all users from the database
//        $stmt = $pdo->query("SELECT id, phone, name, email, isActivated FROM users WHERE JSON_SEARCH(role, 'one', 'admin') IS NULL");
        $stmt = $pdo->query("SELECT id, phone, name, email, isActivated FROM users");
        $users = $stmt->fetchAll();
        echo json_encode(["message"=>"success", "data"=>$users]);
    } catch (Exception $e) {
        http_response_code(404);
        echo json_encode(["message" => "Invalid token: " . $e->getMessage(), "data"=>null]);
    }
}