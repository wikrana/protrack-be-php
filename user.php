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
                echo json_encode(["error" => "User endpoint not found"]);
        }
    }


}

function handleGetLogs(): void
{
    global $pdo;
    $user = authenticateUser();
    // Check if the user has the "admin" role
    if (!isAdmin($user)) {
        http_response_code(401);
        echo json_encode(["error" => "Access denied: Admin role required"]);
        return;
    }

    $stmt = $pdo->query("SELECT * FROM user_logs");
    $logs = $stmt->fetchAll();

    // Decode JSON field 'link' for each log entry
    foreach ($logs as &$log) {
        $log['link'] = isset($log['link']) ? json_decode($log['link'], true) : [];
    }

    echo json_encode($logs);
}

function handleUpdateUser($userId, $input): void
{
    require_once 'logHelper.php';
    global $pdo;
    $user = authenticateUser();
    // Check if the user has the "admin" role
    if (!isAdmin($user)) {
        http_response_code(401);
        echo json_encode(["error" => "Access denied: Admin role required"]);
        return;
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $temp = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$temp){
        echo json_encode(["error" => "No user selected"]);
        return;
    }
    $userDatas = $temp;

    $linkData = [];
    $updateFields = [];
    $params = [];
    foreach ($userDatas as $key => $oldValue) {
        if (array_key_exists($key, $input) && $input[$key] !== $oldValue) {
            $linkData[$key] = [$oldValue, $input[$key]] ?? null;
            $updateFields[] = "$key = ?";
            $params[] = $input[$key] ?? null;
        }
    }

    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(["error" => "No fields to update"]);
        return;
    }
    $params[] = $userId;
    $stmt = $pdo->prepare("UPDATE users SET " . implode(", ", $updateFields) . " WHERE id = ?");
    $stmt->execute($params);
    $name = $userDatas['name'];
    $stmt = $pdo->prepare("INSERT INTO user_logs (tgl, jam, user, aktivitas, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([getDateForLog(),getTimeForLog(), $user['name'], "MEMPERBARUI Akun: $name", json_encode($linkData)]);
    echo json_encode(["message" => "User updated successfully"]);
}
function handleDeleteUser($userId): void
{
    require_once 'logHelper.php';
    global $pdo;
    $user = authenticateUser();
    if (!isAdmin($user)) {
        http_response_code(401);
        echo json_encode(["error" => "Access denied: Admin role required"]);
        return;
    }
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $temp = $stmt->fetch(PDO::FETCH_ASSOC);
    $name = $temp['name'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $stmt = $pdo->prepare("INSERT INTO user_logs (tgl, jam, user, aktivitas, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([getDateForLog(),getTimeForLog(), $user['name'], "MENGHAPUS Akun: $name", null]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(["message" => "User deleted successfully"]);
    } else {
        http_response_code(404);
        echo json_encode(["error" => "User not found"]);
    }
}
function handleActivateUser($userId): void
{
    require_once 'logHelper.php';
    global $pdo;
    $user = authenticateUser();
    if (!isAdmin($user)) {
        http_response_code(401);
        echo json_encode(["error" => "Access denied: Admin role required"]);
        return;
    }
    $stmt = $pdo->prepare("UPDATE users SET isActivated = 1 WHERE id = ?");
    $stmt->execute([$userId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["message" => "User activated successfully"]);
    } else {
        http_response_code(404);
        echo json_encode(["error" => "User not found"]);
    }
}
function handleDeactivateUser($userId): void
{
    require_once 'logHelper.php';
    global $pdo;
    $user = authenticateUser();
    // Check if the user has the "admin" role
    if (!isAdmin($user)) {
        http_response_code(401);
        echo json_encode(["error" => "Access denied: Admin role required"]);
        return;
    }
    $stmt = $pdo->prepare("UPDATE users SET isActivated = 0 WHERE id = ?");
    $stmt->execute([$userId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["message" => "User deactivated successfully"]);
    } else {
        http_response_code(404);
        echo json_encode(["error" => "User not found"]);
    }
}
function handleReadAllUsers(): void
{
    global $pdo;
    try {
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["error" => "Access denied: Admin role required"]);
            return;
        }
        // Fetch all users from the database
        $stmt = $pdo->query("SELECT id, phone, name, email, isActivated FROM users WHERE JSON_SEARCH(role, 'one', 'admin') IS NULL");
        $users = $stmt->fetchAll();
        echo json_encode($users);
    } catch (Exception $e) {
        http_response_code(404);
        echo json_encode(["error" => "Invalid token: " . $e->getMessage()]);
    }
}