<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Для разработки - отключаем проверку CORS в preflight запросах
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Конфигурация
define('USERS_FILE', '../data/users.json');
define('CONTENT_FILE', '../data/content.json');

// Создаем папку data если не существует
if (!file_exists('../data')) {
    mkdir('../data', 0777, true);
}

// Инициализация файлов JSON если они не существуют
function initFiles() {
    if (!file_exists(USERS_FILE)) {
        file_put_contents(USERS_FILE, json_encode([]));
    }
    if (!file_exists(CONTENT_FILE)) {
        file_put_contents(CONTENT_FILE, json_encode([]));
    }
}

initFiles();

// Чтение данных
function readUsers() {
    return json_decode(file_get_contents(USERS_FILE), true) ?: [];
}

function saveUsers($users) {
    file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Основная логика
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

switch ($action) {
    case 'register':
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
            exit;
        }
        
        $users = readUsers();
        
        // Проверка существования пользователя
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                echo json_encode(['success' => false, 'message' => 'Пользователь уже существует']);
                exit;
            }
        }
        
        // Создание нового пользователя
        $newUser = [
            'id' => uniqid(),
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'),
            'role' => 'user'
        ];
        
        $users[] = $newUser;
        saveUsers($users);
        
        echo json_encode(['success' => true, 'message' => 'Регистрация успешна']);
        break;
        
    case 'login':
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        
        $users = readUsers();
        
        foreach ($users as $user) {
            if ($user['username'] === $username && password_verify($password, $user['password'])) {
                // Создаем простой токен
                $token = base64_encode($user['id'] . ':' . $user['username'] . ':' . time());
                
                echo json_encode([
                    'success' => true,
                    'token' => $token,
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'created_at' => $user['created_at']
                    ]
                ]);
                exit;
            }
        }
        
        echo json_encode(['success' => false, 'message' => 'Неверный логин или пароль']);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
}
?>