<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

define('CONTENT_FILE', '../data/content.json');

function readContent() {
    if (!file_exists(CONTENT_FILE)) {
        return [];
    }
    return json_decode(file_get_contents(CONTENT_FILE), true) ?: [];
}

function saveContent($content) {
    file_put_contents(CONTENT_FILE, json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $action = $_GET['action'] ?? '';
    
    if ($action == 'get_all') {
        $content = readContent();
        echo json_encode($content);
    } elseif ($action == 'get_user') {
        $user_id = $_GET['user_id'] ?? '';
        $content = readContent();
        $userContent = array_filter($content, function($item) use ($user_id) {
            return $item['user_id'] == $user_id;
        });
        echo json_encode(array_values($userContent));
    }
} elseif ($method == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $content = readContent();
            
            $newItem = [
                'id' => uniqid(),
                'user_id' => $data['user_id'],
                'title' => $data['title'],
                'content' => $data['content'],
                'author' => $data['author'],
                'date' => date('Y-m-d H:i:s')
            ];
            
            $content[] = $newItem;
            saveContent($content);
            
            echo json_encode(['success' => true, 'id' => $newItem['id']]);
            break;
            
        case 'delete':
            $id = $data['id'];
            $content = readContent();
            
            $newContent = array_filter($content, function($item) use ($id) {
                return $item['id'] != $id;
            });
            
            saveContent(array_values($newContent));
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
    }
}
?>