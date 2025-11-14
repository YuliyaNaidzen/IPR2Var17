<?php
header("Content-Type: application/json; charset=UTF-8");

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/WishlistModel.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With, X-API-Key");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}
function sendError($message, $statusCode = 400) {
    sendResponse(['error' => $message, 'status' => $statusCode], $statusCode);
}

try {
    $apiKey = null;
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'x-api-key') {
                $apiKey = $value;
                break;
            }
        }
    }
    if (!$apiKey && isset($_SERVER['HTTP_X_API_KEY'])) {
        $apiKey = $_SERVER['HTTP_X_API_KEY'];
    }
    error_log("Received API Key: " . ($apiKey ? $apiKey : 'NOT PROVIDED'));
    $auth = new Auth();
    $userId = $auth->authenticate($apiKey);
    
    if (!$userId) {
        error_log("Authentication failed for API key: " . ($apiKey ? $apiKey : 'NOT PROVIDED'));
        sendError('Unauthorized: Invalid or missing API key', 401);
    }
    $method = $_SERVER['REQUEST_METHOD'];
    $requestUri = $_SERVER['REQUEST_URI'];
    
    $path = parse_url($requestUri, PHP_URL_PATH);

    $basePath = dirname($_SERVER['SCRIPT_NAME']);
    if ($basePath != '/' && strpos($path, $basePath) === 0) {
        $path = substr($path, strlen($basePath));
    }
    $path = trim($path, '/');
    $pathParts = explode('/', $path);
    $resource = $pathParts[0] ?? '';
    $id = $pathParts[1] ?? null;
    error_log("Method: $method, Path: $path, Resource: $resource, ID: " . ($id ? $id : 'NULL'));
    if ($resource !== 'wishlists') {
        sendError('Resource not found. Use /wishlists', 404);
    }
    $database = new Database();
    $db = $database->getConnection();
    $wishlistModel = new WishlistModel($db);
    switch ($method) {
        case 'GET':
            if ($id) {
                $stmt = $wishlistModel->readOne($userId, $id);
                if ($stmt->rowCount() > 0) {
                    $wishlistItem = $stmt->fetch(PDO::FETCH_ASSOC);
                    sendResponse($wishlistItem);
                } else {
                    sendError('Wishlist item not found', 404);
                }
            } else {
                $stmt = $wishlistModel->readAll($userId);
                $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                sendResponse([
                    'user_id' => (int)$userId,
                    'items' => $wishlistItems,
                    'count' => count($wishlistItems)
                ]);
            }
            break;

        case 'POST':
            $input = file_get_contents("php://input");
            $data = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                sendError('Invalid JSON data: ' . json_last_error_msg());
            }
            
            if (!isset($data['product_id'])) {
                sendError('Product ID is required');
            }
            
            $productId = $data['product_id'];
            
            if (!is_numeric($productId)) {
                sendError('Product ID must be a number');
            }
            
            $result = $wishlistModel->create($userId, (int)$productId);
            
            if ($result === false) {
                sendError('Product is already in wishlist', 409);
            }
            
            sendResponse([
                'message' => 'Product added to wishlist',
                'id' => $result,
                'user_id' => (int)$userId,
                'product_id' => (int)$productId
            ], 201);
            break;

        case 'PUT':
            if (!$id) {
                sendError('ID is required for update');
            }
            
            $input = file_get_contents("php://input");
            $data = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                sendError('Invalid JSON data: ' . json_last_error_msg());
            }
            
            if (!isset($data['product_id'])) {
                sendError('Product ID is required');
            }
            
            $productId = $data['product_id'];
            
            if (!is_numeric($productId)) {
                sendError('Product ID must be a number');
            }
            
            $result = $wishlistModel->update($userId, $id, (int)$productId);
            
            if ($result) {
                sendResponse([
                    'message' => 'Wishlist item updated successfully',
                    'id' => (int)$id,
                    'product_id' => (int)$productId
                ]);
            } else {
                sendError('Failed to update wishlist item or item not found', 404);
            }
            break;

        case 'DELETE':
            if ($id) {
                $result = $wishlistModel->delete($userId, $id);
            } else {
                $productId = $_GET['product_id'] ?? null;
                if (!$productId) {
                    sendError('Either ID or product_id is required for deletion');
                }
                $result = $wishlistModel->deleteByProduct($userId, $productId);
            }
            
            if ($result) {
                sendResponse(['message' => 'Wishlist item deleted successfully']);
            } else {
                sendError('Wishlist item not found', 404);
            }
            break;

        default:
            sendError('Method not allowed', 405);
            break;
    }

} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendError('Server error: ' . $e->getMessage(), 500);
}
?>