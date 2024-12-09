<?php
require_once 'accountMiddleware.php';

function handleProjectRoutes($method, $segments, $input): void
{
    try {

        $id = $segments[2] ?? '';
        if ($method === 'POST' && $segments[1] === 'create') {
            handleProjectCreate();
        } else if ($method === 'POST' && $segments[1] === 'update') {
            if (is_numeric($id)) {
                handleProjectUpdate($id);
            }
        } else if ($method === 'POST' && $segments[1] === 'progress') {
            if (is_numeric($id)) {
                handleProjectProgressUpdate($id, $input);
            }
        }
        else if ($method === 'POST' && $segments[1] === 'version-check') {
            handleCheckVersion($input);
        }
        else if ($method === 'DELETE' && $segments[1] === 'delete') {
            if (is_numeric($id)) {
                handleProjectDelete($id);
            }
        }
        else if ($method === 'DELETE' && $segments[1] === 'delete-document') {
            if (is_numeric($id)) {
                handleDeleteDocument($id);
            }
        }
        else if ($method === 'GET' && $segments[1] === 'lists') {
            if (is_numeric($id)) {
                handleGetOneProjects($id);
            }
            else{
                handleGetAllProjects();
            }
        }
        else if ($method === 'GET' && $segments[1] === 'logs') {
            if (is_numeric($id)) {
                handleGetProjectLogs($id);
            }
        } else if ($method === 'POST' && $segments[1] === 'add-document') {
            if (is_numeric($id)) {
                handleAddDocument($id);
            }
        }
        else if ($method === 'GET' && $segments[1] === 'lists-document') {
            if (is_numeric($id)) {
                handleGetDocuments($id);
            }
        }
        else {
            http_response_code(404);
            echo json_encode(["meta"=> ["code"=> 404,"message" => "Route not found"]]);
        }
    }
    catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleCheckVersion($input):void
{
    try {
        global $pdo;
        $user = authenticateUser();
        $result = [];
        $dataFromBody1 = $input['id'];
        $dataFromBody2 = $input['version'];
        if (count($dataFromBody1) != count($dataFromBody2)){
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Data tidak sesuai!"]]);
            return;
        }
        $stmt = $pdo->query("SELECT id_project, COUNT(*) as version FROM project_logs GROUP BY id_project");
        $datas = $stmt->fetchAll();
        for ($i = 0; $i < count($datas);$i++){
            $id = $datas[$i]['id_project'];
            if (in_array($id, $dataFromBody1)){
                $index = array_search($id, $dataFromBody1);
                $total1 = $datas[$i]['version'];
                $total2 = $dataFromBody2[$index];
                $diff = $total1 - $total2;
                if ($diff > 0){
                    $projectData = [];
                    $stmt = $pdo->query("SELECT type, link FROM project_logs WHERE id_project = $id ORDER BY id DESC LIMIT $diff");
                    $logs = $stmt->fetchAll();
                    $projectData["version"] = $total1;
                    foreach ($logs as $value){
                        if ($value['type'] == 1){
                            $temporaryData = json_decode($value['link']);
                            foreach ($temporaryData as $key => $newValue) {
                                $projectData[$key] = $newValue[1];
                            }
                        }
                    }
//                    $result[] = ["prompt" => $prompt, "difference" => $diff, "data" => $projectData, "logs" => array_reverse($logs)];
                    $result[] = ["prompt" => "UPDATE", "id" => $id, "difference" => $diff, "data" => $projectData ];
                }
                unset($dataFromBody1[$index]);
                unset($dataFromBody2[$index]);
            }else{
                $diff = $datas[$i]['version'];
                $stmt = $pdo->query("SELECT * FROM projects WHERE id = $id");
                $projectData = $stmt->fetchAll();
                $projectData = $projectData[0];
                $projectData["version"] = $diff;
//                $stmt = $pdo->query("SELECT * FROM project_logs WHERE id_project = $id");
//                $logs = $stmt->fetchAll();
//                $result[] = ["prompt" => "INSERT", "difference" => $diff, "data" => $projectData, "logs" => array_reverse($logs)];
                $result[] = ["prompt" => "INSERT","id"=> $id, "difference" => $diff, "data" => $projectData];
            }
        }
        foreach ($dataFromBody1 as $tempData){
            $idDelete = $tempData;
            $result[] = ["prompt" => "DELETE","difference"=>0, "id"=> $idDelete, "data" => null];
        }
        echo json_encode(["meta"=> ["code"=> 200,"message"=>"success"], "data"=>$result]);

    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleDeleteDocument($id):void
{
    try {
        global $pdo;
        require_once 'logHelper.php';
        $user = authenticateUser();
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["meta"=> ["code"=> 401,"message" => "Access denied: Admin role required"]]);
            return;
        }
        $stmt = $pdo->query("SELECT id, id_project, document_name, path FROM project_files where id = $id");
        $tmp = $stmt->fetchAll();
        if (!$tmp){
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Dokumen tidak ditemukan"]]);
            return;
        }
        $tmp = $tmp[0];
        $name = $tmp['document_name'];
        $path = __DIR__ . $tmp['path'];
        if (file_exists($path)){
            if (!unlink($path)) {
                http_response_code(400);
                echo json_encode(["meta"=> ["code"=> 400,"message" => "Failed to delete the existing file"]]);
                return;
            }
            $stmt = $pdo->query("DELETE FROM project_files where id = $id");
            $stmt->execute();
            makeLogProject([2, $tmp['id_project'], getDateForLog(),getTimeForLog(),$user['name'], "MENGHAPUS Dokumen: $name", null]);
            echo json_encode(["meta"=> ["code"=> 200,"message" => "Berhasil Menghapus Dokumen"]]);
        }
        else{
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Dokumen tidak ditemukan"]]);
        }
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleGetDocuments($id):void
{
    try {
        global $pdo;
        $user = authenticateUser();
        $stmt = $pdo->query("SELECT * FROM project_files where id_project = $id");
        $datas = $stmt->fetchAll();
        for ($i = 0; $i < count($datas); $i++) {
            $datas[$i]['path'] = "https://gspi-protrack.my.id/api" . $datas[$i]['path'];
        }
        echo json_encode(["meta"=> ["code"=> 200,"message"=> "success"], "data"=>$datas]);
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleAddDocument($id):void
{
    try {
        global $pdo;
        require_once 'logHelper.php';
        $user = authenticateUser();
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["meta"=> ["code"=> 401,"message" => "Access denied: Admin role required"]]);
            return;
        }
        // Check if files are uploaded
        if (!isset($_FILES['document']) ||
            !isset($_POST['document_name'])
        ) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Data yang dikirimkan tidak lengkap!"]]);
            return;
        }
        $docName = $_POST['document_name'];
        $stmt = $pdo->query("SELECT * FROM project_files where document_name = '$docName' AND id_project = $id");
        $datas = $stmt->fetchAll();
        $dataCount = count($datas);
        $filepath = '/files/' . $id . '/document/';
        $file = $_FILES['document'];
        // Ensure the file is a zip
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($fileExtension) !== 'pdf') {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "File harus berbentuk .pdf"]]);
            exit;
        }
        if (!is_dir(__DIR__ . $filepath)) {
            mkdir(__DIR__ . $filepath, 0777, true);
        }
        $file_name = $file['name'];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Error upload file!: " . $file_name]]);
            return;
        }
        if ($dataCount > 0){
            $ids = $datas[0]['id'];
            if (file_exists(__DIR__ . $datas[0]['path'])){
                if (!unlink(__DIR__ . $datas[0]['path'])) {
//                    http_response_code(400);
//                    echo json_encode(["meta"=> ["code"=> 400,"message" => "Failed to delete the existing file"]]);
                }
            }
            $path = $filepath . $file_name;
            $filePathName = __DIR__ . $path;
            if (!move_uploaded_file($file['tmp_name'], $filePathName)) {
                http_response_code(400);
                echo json_encode(["meta"=> ["code"=> 400,"message" => "Gagal menyimpan dokumen"]]);
                return;
            }
            $stmtUpdate = $pdo->prepare("UPDATE project_files SET file_name = '$file_name', path = '$path' 
                     WHERE id = $ids AND id_project = $id");
            $stmtUpdate->execute();
            makeLogProject([2, $id, getDateForLog(),getTimeForLog(),$user['name'], "MEMPERBAHARUI Dokumen: $docName", null]);
            echo json_encode(["meta"=> ["code"=> 200,"message" => "Berhasil Memperbaharui Dokumen"]]);
        }
        else{
            $path = $filepath . $file_name;
            $filePathName = __DIR__ . $path;
            if (!move_uploaded_file($file['tmp_name'], $filePathName)) {
                http_response_code(400);
                echo json_encode(["meta"=> ["code"=> 400,"message" => "Gagal menyimpan dokumen"]]);
                return;
            }
            $stmtInsert = $pdo->prepare("INSERT into project_files (id_project, file_name, document_name, path)
                    VALUES ($id, '$file_name', '$docName', '$path')");
            $stmtInsert->execute();
            makeLogProject([2, $id, getDateForLog(),getTimeForLog(),$user['name'], "MENAMBAH Dokumen: $docName", null]);
            echo json_encode(["meta"=> ["code"=> 200,"message" => "Berhasil Menambah Dokumen"]]);
        }
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleGetOneProjects($id):void
{
    try {
        global $pdo;
        $user = authenticateUser();
        $stmt = $pdo->query("SELECT * FROM projects where id = $id");
        $datas = $stmt->fetchAll();
        echo json_encode(["meta"=> ["code"=> 200,"message" => "success"], "data"=>$datas[0] ?? null]);
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleGetAllProjects(): void
{
    try {
        global $pdo;
        $user = authenticateUser();
        $stmt = $pdo->query("SELECT * FROM projects");
        $datas = $stmt->fetchAll();
        echo json_encode(["meta"=> ["code"=> 200,"message" => "success"], "data"=>$datas ?? []]);
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleGetProjectLogs($id):void
{
    try {
        global $pdo;
        $user = authenticateUser();
        $stmt = $pdo->query("SELECT id,tgl,jam,user,aktivitas,link FROM project_logs where id_project = $id");
        $datas = $stmt->fetchAll();
        for($i = 0; $i < count($datas); $i++){
            $datas[$i]['link'] = json_decode($datas[$i]['link']);
        }
        echo json_encode(["meta"=> ["code"=> 200,"message" => "success"], "data"=>$datas ?? []]);
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleProjectProgressUpdate($id, $input):void
{
    try {
        require_once 'logHelper.php';
        global $pdo;
        $user = authenticateUser();
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $temp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$temp) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Project tidak ditemukan!"]]);
            return;
        }
        $linkData = [];
        $updateFields = [];
        $params = [];
        foreach ($temp as $key => $oldValue) {
            if (array_key_exists($key, $input) && $input[$key] !== $oldValue) {
                $linkData[$key] = [$oldValue, $input[$key]] ?? null;
                $updateFields[] = "$key = ?";
                $params[] = $input[$key] ?? null;
            }
        }
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "No fields to update"]]);
            return;
        }
        $params[] = $id;
        $stmt = $pdo->prepare("UPDATE projects SET " . implode(", ", $updateFields) . " WHERE id = ?");
        $stmt->execute($params);
        $name = $temp['project_name'];
        makeLogProject([1, $id, getDateForLog(),getTimeForLog(),$user['name'], "MEMPERBARUI Progress Project: $name", json_encode($linkData)]);
        echo json_encode(["meta"=> ["code"=> 200, "message" => "Progress project berhasil diupdate"]]);
    }catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleProjectDelete($id):void
{
    try {
        global $pdo;
        $user = authenticateUser();
        $isUpdateFile = false;
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["meta"=> ["code"=> 401,"message" => "Access denied: Admin role required"]]);
            return;
        }
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["meta"=> ["code"=> 200,"message" => "Project Berhasil terhapus"]]);
    }
    catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleProjectUpdate($id): void
{
    try {
        global $pdo;
        require_once 'logHelper.php';
        require_once 'dateConverter.php';
        $user = authenticateUser();
        $isUpdateFile = false;
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["meta"=> ["code"=> 401,"message" => "Access denied: Admin role required"]]);
            return;
        }
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $temp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$temp) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Project tidak ditemukan"]]);
            return;
        }
        $linkData = [];
        $updateFields = [];
        $params = [];
        if (isset($_FILES['aoi'])){
            $uploadDirAoi = __DIR__ . '/files/' . $id . '/';
            $file1 = $_FILES['aoi'];
            uploadFromZip($file1, $uploadDirAoi, 'aoi.zip');
            $isUpdateFile = true;
        }
        if (isset($_FILES['rencana_titik_control'])){
            $uploadDirGPS = __DIR__ . '/files/' . $id . '/';
            $file2 = $_FILES['rencana_titik_control'];
            uploadFromZip($file2, $uploadDirGPS, 'gps.zip');
            $isUpdateFile = true;
        }
        if (isset($_POST['project_name'])){
            if ($_POST['project_name'] != $temp['project_name']){
                $linkData['project_name'] = [$temp['project_name'], $_POST['project_name']] ?? null;
                $updateFields[] = "project_name = ?";
                $params[] = $_POST['project_name'];
            }
        }
        if (isset($_POST['start_date'])){
            $start = getDateFromString($_POST['start_date']);
            if ($start != $temp['start_date']) {
                $linkData['start_date'] = [$temp['start_date'], $start] ?? null;
                $updateFields[] = "start_date = ?";
                $params[] = $start;
            }
        }
        if (isset($_POST['deadline_date'])){
            $end = getDateFromString($_POST['deadline_date']);
            if ($end != $temp['deadline_date']) {
                $linkData['deadline_date'] = [$temp['deadline_date'], $end] ?? null;
                $updateFields[] = "deadline_date = ?";
                $params[] = $end;
            }
        }
        if (empty($updateFields) && !$isUpdateFile) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "No fields to update"]]);
            return;
        }
        else if(empty($updateFields) && $isUpdateFile){
            echo json_encode(["meta"=> ["code"=> 200,"message" => "Update file berhasil"]]);
            return;
        }
        $params[] = $id;
        $stmt = $pdo->prepare("UPDATE projects SET " . implode(", ", $updateFields) . " WHERE id = ?");
        $stmt->execute($params);
        $name = $temp['project_name'];
        makeLogProject([1, $id, getDateForLog(),getTimeForLog(),$user['name'], "MEMPERBARUI Project: $name", json_encode($linkData)]);
        // Success response
        echo json_encode(["meta"=> ["code"=> 200,"message" => "Project berhasil diupdate"]]);

    }
    catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}

function handleProjectCreate(): void
{
    try {
        global $pdo;
        require_once 'logHelper.php';
        require_once 'dateConverter.php';
        $user = authenticateUser();
        // Check if the user has the "admin" role
        if (!isAdmin($user)) {
            http_response_code(401);
            echo json_encode(["meta"=> ["code"=> 401,"message" => "Access denied: Admin role required"]]);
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
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Data yang dikirimkan tidak lengkap!"]]);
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
        makeLogProject([1, $lastInsertId, getDateForLog(),getTimeForLog(),$user['name'], "MEMBUAT Project: $name", null]);
        // Success response
        echo json_encode(["meta"=> ["code"=> 200,"message" => "Project berhasil ditambahkan"]]);
    }
    catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
    }
}
function makeLogProject($logDatas): void
{
    try {
        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO project_logs (type, id_project, tgl, jam, user, aktivitas, link) 
                VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute($logDatas);
    }catch (Exception $e){
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,"message" => $e->getMessage()]]);
        exit;
    }
}
function uploadFromZip($file, $filepath, $filename): void
{
    try {
        if (!is_dir($filepath)) {
            mkdir($filepath, 0777, true);
        }
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if ($file["error"] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Error upload file!"]]);
            exit;
        }
        // Ensure the file is a zip
        if (strtolower($fileExtension) !== 'zip') {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "File harus berbentuk .zip"]]);
            exit;

        }
        $filePathName = $filepath . $filename;
        if (!move_uploaded_file($file['tmp_name'], $filePathName)) {
            http_response_code(400);
            echo json_encode(["meta"=> ["code"=> 400,"message" => "Gagal to menyimpan file aoi"]]);
            exit;

        }
    }
    catch (Exception $e){
        http_response_code(400);
        echo json_encode(["meta"=> ["code"=> 400,'message' => $e->getMessage()]]);
        exit;
    }
}