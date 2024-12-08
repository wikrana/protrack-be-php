<?php

require_once 'accountMiddleware.php';

function handleProjectRoutes($method, $segments): void
{
    if ($method === 'POST' && $segments[1] === 'create') {
        handleFileUpload();
    } else {
        http_response_code(404);
        echo json_encode(["message" => "Route not found"]);
    }
}

function handleFileUpload(): void
{
    try {
        global $pdo;
        require_once 'logHelper.php';
        require_once 'dateConverter.php';
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["message" => "Access denied: Admin role required"]);
            return;
        }
        // Check if files are uploaded
        if (!isset($_FILES['aoi']) ||
            !isset($_FILES['rencana_titik_control']) ||
            !isset($_POST['project_name']) ||
            !isset($_POST['start_date']) ||
            !isset($_POST['deadline_date'])
        ) {
            http_response_code(400);
            echo json_encode(["message" => "Data yang dikirimkan tidak lengkap!"]);
            return;
        }
        $start = getDateFromString($_POST['start_date']);
        $end = getDateFromString($_POST['deadline_date']);
        $stmt = $pdo->prepare("INSERT INTO projects (project_name, start_date, deadline_date,
                      gps_current, gps_total, uav_current, uav_total) VALUES (?, ?, ?, ?, ?,?,?)");
        $stmt->execute([$_POST['project_name'], $start, $end, 0,0,0,0]);
        // Retrieve the last inserted ID
        $lastInsertId = $pdo->lastInsertId();
        // Define upload directory
        $uploadDirAoi = __DIR__ . '/files/' . $lastInsertId . '/';
        $uploadDirGPS = __DIR__ . '/files/' . $lastInsertId . '/';
        $file1 = $_FILES['aoi'];
        $file2 = $_FILES['rencana_titik_control'];
        uploadFromZip($file1, $uploadDirAoi, 'aoi.zip');
        uploadFromZip($file2, $uploadDirGPS, 'gps.zip');
        $name = $_POST['project_name'];
        makeLogProject([$lastInsertId, getDateForLog(),getTimeForLog(),$user['name'], "MEMPERBARUI Akun: $name", null]);
        // Success response
        echo json_encode([
            "message" => "Project berhasil ditambahkan"
        ]);
    }
    catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => $e->getMessage()]);
    }
}
function makeLogProject($logDatas): void
{
    try {
        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO project_logs (id_project, tgl, jam, user, aktivitas, link) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute($logDatas);
    }catch (Exception $e){
        http_response_code(500);
        echo json_encode(['message' => $e->getMessage()]);
        return;
    }
}
function uploadFromZip($file, $filepath, $filename): void
{
    try {
        if (!is_dir($filepath)) {
            mkdir($filepath, 0777, true);
        }
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if ($file['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(["error" => "Error upload file!"]);
            return;
        }
        // Ensure the file is a zip
        if (strtolower($fileExtension) !== 'zip') {
            http_response_code(400);
            echo json_encode(["error" => "File harus berbentuk .zip"]);
            return;
        }
        $filePathName = $filepath . $filename;
        if (!move_uploaded_file($file['tmp_name'], $filePathName)) {
            http_response_code(500);
            echo json_encode(["error" => "Gagal to menyimpan file aoi"]);
            return;
        }
    }
    catch (Exception $e){
    http_response_code(500);
    echo json_encode(['message' => $e->getMessage()]);
    return;
}
}