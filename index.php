<?php

header("Content-Type: application/json");

$input = json_decode(file_get_contents('php://input'), true);
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$requestUri = rtrim($requestUri, '/');

// Split the request URI to get the first segment (e.g., /auth/login -> ["auth", "login"])
$segments = explode('/', trim($requestUri, '/'));

array_shift($segments);

// Determine the main route (e.g., "auth" or "users")
$mainRoute = $segments[0] ?? '';

require_once 'pdo.php';

// Route based on the main segment
switch ($mainRoute) {
    case 'auth':
        require_once 'auth.php';
        handleAuthRoutes($method, $segments, $input);
        break;

    case 'user':
        require_once 'user.php';
        handleUserRoutes($method, $segments, $input);
        break;

    case 'decode-token':
        require_once 'accountMiddleware.php';
        handleDecodeToken();
        break;
    case 'project':
        require_once 'project.php';
        handleProjectRoutes($method, $segments, $input);
        break;

    default:
        if ($mainRoute == ""){
            try {
                echo json_encode(["meta"=> ["code"=> 200,"message" => "Connected!"]]);
            }catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(["meta"=> ["code"=> 500,"message" => $e->getMessage()]]);
            }
            break;
        }
        else{
            http_response_code(404);
            echo json_encode(["meta"=> ["code"=> 404,"message" => "Endpoint not found: $requestUri"]]);
        }
}