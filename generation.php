<?php
require_once 'config/Database.php';
require_once 'config/Auth.php';

// Включаем вывод ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $auth = new Auth();
    // Получаем список пользователей для выбора
    $users = $auth->getAllUsers();
} catch (Exception $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

// Обработка генерации нового ключа
if ($_POST['action'] ?? '' === 'generate_key') {
    $selected_user_id = $_POST['user_id'] ?? '';
    
    if (empty($selected_user_id)) {
        $error = "Пожалуйста, выберите пользователя";
    } else {
        try {
            $result = $auth->createApiKey($selected_user_id);
            
            if ($result) {
                $success = true;
                $generated_key = $result['plain_key'];
                $generated_user_id = $selected_user_id;
            } else {
                $error = "Ошибка при создании API ключа";
            }
        } catch (Exception $e) {
            $error = "Ошибка: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Генерация API ключей - Wishlists</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        .api-key-display {
            border: 2px solid #4a90e2;
            padding: 15px;
            font-family: monospace;
            margin: 20px 0;
            background: #f8f9fa;
            font-size: 16px;
            font-weight: bold;
            color: #d35400;
            word-break: break-all;
            border-radius: 4px;
        }
        button {
            background: #4a90e2;
            color: white;
            border: none;
            padding: 12px 24px;
            cursor: pointer;
            border-radius: 4px;
            font-size: 16px;
            transition: background 0.3s;
            width: 100%;
            margin-top: 15px;
        }
        button:hover {
            background: #357ae8;
        }
        button:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        .success {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
        }
        .info {
            background: #e8f4fd;
            border: 1px solid #4a90e2;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            font-size: 14px;
            text-align: left;
        }
        .security-note {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 12px;
        }
        .form-group {
            margin: 15px 0;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            background: white;
        }
        .user-stats {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Генератор API ключей</h1>
        
        <?php if (isset($success) && $success): ?>
            <div class="success">
                <h3>API ключ успешно создан!</h3>
                <p><strong>Пользователь ID:</strong> <?php echo htmlspecialchars($generated_user_id); ?></p>
                <div class="api-key-display"><?php echo htmlspecialchars($generated_key); ?></div>
                <p><strong>Сохраните этот ключ! Он больше не будет показан.</strong></p>
                <div class="security-note">
                    <strong>Безопасность:</strong> Ключ захеширован в базе данных
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error">
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>
        
        <div class="info">
            <h3>Информация</h3>
            <p>API ключ необходим для доступа к REST API Wishlists</p>
            <p>Каждый пользователь может иметь несколько активных API ключей</p>
            <div class="security-note">
                <strong>Безопасность:</strong> Все ключи хранятся в захешированном виде
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="generate_key">
            
            <div class="form-group">
                <label for="user_id">👤 Выберите пользователя:</label>
                <select name="user_id" id="user_id" required>
                    <option value="">-- Выберите пользователя --</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo htmlspecialchars($user['id']); ?>" 
                                <?php echo (isset($selected_user_id) && $selected_user_id == $user['id']) ? 'selected' : ''; ?>>
                            Пользователь ID: <?php echo htmlspecialchars($user['id']); ?>
                            <?php if (isset($user['active_keys'])): ?>
                                (Активных ключей: <?php echo htmlspecialchars($user['active_keys']); ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (isset($selected_user_id) && $selected_user_id): ?>
                <div class="user-stats">
                    <strong>Статистика пользователя ID <?php echo htmlspecialchars($selected_user_id); ?>:</strong><br>
                    Активных API ключей: <?php echo $auth->countUserActiveKeys($selected_user_id); ?><br>
                    Всего избранных товаров: <?php echo $auth->countUserWishlists($selected_user_id); ?>
                </div>
            <?php endif; ?>

            <button type="submit" id="generate-btn">Сгенерировать новый API ключ</button>
        </form>

        <div class="info">
            <h3>Как использовать:</h3>
            <p>1. Выберите пользователя из списка</p>
            <p>2. Нажмите "Сгенерировать новый API ключ"</p>
            <p>3. Сохраните сгенерированный ключ</p>
            <p>4. Используйте в заголовках запросов: <code>X-API-Key: ваш_ключ</code></p>
        </div>
    </div>

    <script>
        // Динамическое обновление статистики при выборе пользователя
        document.getElementById('user_id').addEventListener('change', function() {
            // Можно добавить AJAX запрос для обновления статистики без перезагрузки страницы
            // Пока просто разрешаем/запрещаем кнопку
            const generateBtn = document.getElementById('generate-btn');
            generateBtn.disabled = !this.value;
        });

        // Инициализация состояния кнопки
        document.addEventListener('DOMContentLoaded', function() {
            const userIdSelect = document.getElementById('user_id');
            const generateBtn = document.getElementById('generate-btn');
            generateBtn.disabled = !userIdSelect.value;
        });
    </script>
</body>
</html>