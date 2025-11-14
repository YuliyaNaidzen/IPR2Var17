<?php
class Auth {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    // Метод аутентификации (для API)
    public function authenticate($apiKey) {
        if (empty($apiKey)) {
            return false;
        }

        // Получаем все активные ключи пользователей
        $query = "SELECT id, api_key, user_id FROM api_keys WHERE is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $keys = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Проверяем каждый ключ с помощью password_verify
        foreach ($keys as $key) {
            if (password_verify($apiKey, $key['api_key'])) {
                return $key['user_id'];
            }
        }
        
        return false;
    }

    // Метод для создания API ключа с хешированием
    public function createApiKey($userId) {
        // Генерируем случайный ключ
        $plainKey = 'user_' . $userId . '_' . bin2hex(random_bytes(16));
        
        // Хешируем ключ перед сохранением в базу
        $hashedKey = password_hash($plainKey, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO api_keys (api_key, user_id) VALUES (:api_key, :user_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $hashedKey);
        $stmt->bindParam(":user_id", $userId);
        
        if ($stmt->execute()) {
            return [
                'plain_key' => $plainKey,
                'user_id' => $userId,
                'hashed_key' => $hashedKey
            ];
        }
        
        return false;
    }

    // Получить всех пользователей (из таблицы wishlists)
    public function getAllUsers() {
        $query = "SELECT DISTINCT user_id as id FROM wishlists 
                 UNION 
                 SELECT DISTINCT user_id as id FROM api_keys 
                 ORDER BY id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Добавляем информацию о количестве активных ключей
        foreach ($users as &$user) {
            $user['active_keys'] = $this->countUserActiveKeys($user['id']);
        }
        
        return $users;
    }

    // Подсчитать количество активных ключей пользователя
    public function countUserActiveKeys($userId) {
        $query = "SELECT COUNT(*) as count FROM api_keys WHERE user_id = :user_id AND is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    // Подсчитать количество избранных товаров пользователя
    public function countUserWishlists($userId) {
        $query = "SELECT COUNT(*) as count FROM wishlists WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    // Создать нового пользователя (если нужно)
    public function createUser($userId) {
        // Проверяем, существует ли пользователь
        $query = "SELECT 1 FROM (SELECT user_id FROM wishlists UNION SELECT user_id FROM api_keys) as users WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            // Пользователь не существует, можно создать тестовую запись
            $query = "INSERT INTO wishlists (user_id, product_id) VALUES (:user_id, 999)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $userId);
            $stmt->execute();
            
            return true;
        }
        
        return false;
    }
}
?>