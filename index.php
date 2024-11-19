<?php

header("Content-Type: application/json");

$input = json_decode(file_get_contents('php://input'), true);
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$requestUri = rtrim($requestUri, '/');

// Split the request URI to get the first segment (e.g., /auth/login -> ["auth", "login"])
$segments = explode('/', trim($requestUri, '/'));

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

    default:
        http_response_code(404);
        echo json_encode(["error" => "Endpoint not found: $requestUri"]);
}