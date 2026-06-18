<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';
session_start();

$action = $_GET['action'] ?? '';

// Регистрация
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $phone = $data['phone'] ?? '';
    $password = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);
    
    if (!$name || !$email || !$data['password']) {
        echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
        exit;
    }
    
    $role = ($email === 'admin@fortunyashki.ru') ? 'admin' : 'user';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $password, $role]);
        echo json_encode(['success' => true, 'message' => 'Регистрация успешна', 'role' => $role]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Email уже существует']);
    }
    exit;
}

// Вход
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone'], 'role' => $user['role']]]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Неверный email или пароль']);
    }
    exit;
}

// Проверка авторизации
if ($action === 'me') {
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        echo json_encode(['success' => true, 'user' => $stmt->fetch()]);
    } else {
        echo json_encode(['success' => false, 'user' => null]);
    }
    exit;
}

// Выход
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

// Товары
if ($action === 'products') {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id");
    echo json_encode(['success' => true, 'products' => $stmt->fetchAll()]);
    exit;
}

// Корзина - получить
if ($action === 'cart' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'items' => [], 'total' => 0]);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT c.id as cart_id, c.quantity, p.* FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $items = $stmt->fetchAll();
    $total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    
    echo json_encode(['success' => true, 'items' => $items, 'total' => $total]);
    exit;
}

// Корзина - добавить (С ПРОВЕРКОЙ НАЛИЧИЯ)
if ($action === 'add_to_cart' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Авторизуйтесь']);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $product_id = $data['product_id'] ?? 0;
    $quantity = $data['quantity'] ?? 1;
    
    // Проверяем наличие на складе
    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Товар не найден']);
        exit;
    }
    
    // Получаем текущее количество в корзине
    $stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    $cartItem = $stmt->fetch();
    $currentInCart = $cartItem ? $cartItem['quantity'] : 0;
    $newTotal = $currentInCart + $quantity;
    
    // Проверяем, не превышает ли общее количество наличие
    if ($newTotal > $product['stock']) {
        echo json_encode(['success' => false, 'message' => 'Недостаточно товара на складе. Доступно: ' . $product['stock'] . ' шт.']);
        exit;
    }
    
    if ($cartItem) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $_SESSION['user_id'], $product_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Товар добавлен в корзину']);
    exit;
}

// Корзина - обновить (С ПРОВЕРКОЙ НАЛИЧИЯ)
if ($action === 'update_cart' && $_SERVER['REQUEST_METHOD'] === 'PUT') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false]);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $cart_id = $data['cart_id'] ?? 0;
    $new_quantity = $data['quantity'] ?? 0;
    
    // Получаем информацию о товаре в корзине
    $stmt = $pdo->prepare("
        SELECT c.product_id, p.stock 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.id = ? AND c.user_id = ?
    ");
    $stmt->execute([$cart_id, $_SESSION['user_id']]);
    $cartItem = $stmt->fetch();
    
    if (!$cartItem) {
        echo json_encode(['success' => false, 'message' => 'Товар не найден в корзине']);
        exit;
    }
    
    if ($new_quantity <= 0) {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $_SESSION['user_id']]);
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Проверяем, не превышает ли новое количество наличие
    if ($new_quantity > $cartItem['stock']) {
        echo json_encode(['success' => false, 'message' => 'Недостаточно товара на складе. Доступно: ' . $cartItem['stock'] . ' шт.']);
        exit;
    }
    
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_quantity, $cart_id, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
    exit;
}

// Корзина - удалить
if ($action === 'remove_from_cart' && $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false]);
        exit;
    }
    $cart_id = $_GET['id'] ?? 0;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
    exit;
}

// Оформление заказа (с проверкой наличия)
if ($action === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Авторизуйтесь']);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT c.*, p.price, p.stock, p.name 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $items = $stmt->fetchAll();
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Корзина пуста']);
        exit;
    }
    
    // Проверяем наличие всех товаров
    foreach ($items as $item) {
        if ($item['quantity'] > $item['stock']) {
            echo json_encode(['success' => false, 'message' => 'Товара "' . $item['name'] . '" недостаточно на складе. Доступно: ' . $item['stock'] . ' шт.']);
            exit;
        }
    }
    
    $total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, address) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $total, $data['address'] ?? 'Самовывоз']);
    $order_id = $pdo->lastInsertId();
    
    foreach ($items as $item) {
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
        
        // Уменьшаем количество на складе
        $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $item['product_id']]);
    }
    
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    echo json_encode(['success' => true, 'message' => 'Заказ оформлен!']);
    exit;
}

// Отзывы
if ($action === 'reviews') {
    $stmt = $pdo->query("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE approved = 1 ORDER BY created_at DESC LIMIT 10");
    echo json_encode(['success' => true, 'reviews' => $stmt->fetchAll()]);
    exit;
}

if ($action === 'add_review' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Авторизуйтесь']);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, rating, comment, approved) VALUES (?, ?, ?, 0)");
    $stmt->execute([$_SESSION['user_id'], $data['rating'] ?? 5, $data['comment'] ?? '']);
    echo json_encode(['success' => true, 'message' => 'Спасибо за отзыв!']);
    exit;
}

// Заказы пользователя
if ($action === 'orders') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'orders' => []]);
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    echo json_encode(['success' => true, 'orders' => $stmt->fetchAll()]);
    exit;
}

// Админ: все отзывы
if ($action === 'admin_reviews' && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $stmt = $pdo->query("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id ORDER BY created_at DESC");
    echo json_encode(['success' => true, 'reviews' => $stmt->fetchAll()]);
    exit;
}

// Админ: одобрить отзыв
if ($action === 'approve_review' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare("UPDATE reviews SET approved = 1 WHERE id = ?");
    $stmt->execute([$data['review_id']]);
    echo json_encode(['success' => true]);
    exit;
}

// Админ: удалить отзыв
if ($action === 'delete_review' && $_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$_GET['id'] ?? 0]);
    echo json_encode(['success' => true]);
    exit;
}

// Админ: все товары
if ($action === 'admin_products' && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id");
    echo json_encode(['success' => true, 'products' => $stmt->fetchAll()]);
    exit;
}

// Админ: добавить товар
if ($action === 'admin_add_product' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image, stock, fortune) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$data['name'], $data['description'], $data['price'], $data['image'] ?? 'assets/images/default.jpg', $data['stock'] ?? 50, $data['fortune'] ?? 'Пусть удача будет с вами!']);
    echo json_encode(['success' => true, 'message' => 'Товар добавлен']);
    exit;
}

// Админ: удалить товар
if ($action === 'admin_delete_product' && $_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_GET['id'] ?? 0]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
?>