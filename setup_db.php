<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("DROP DATABASE IF EXISTS fortunyashki");
    $pdo->exec("CREATE DATABASE fortunyashki");
    $pdo->exec("USE fortunyashki");
    
    // Таблицы...
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        phone VARCHAR(20),
        password VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin') DEFAULT 'user'
    )");
    
    $pdo->exec("CREATE TABLE products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image VARCHAR(255),
        stock INT DEFAULT 0,
        fortune VARCHAR(255) DEFAULT 'Пусть удача будет с вами!'
    )");
    
    $pdo->exec("CREATE TABLE cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT DEFAULT 1
    )");
    
    $pdo->exec("CREATE TABLE orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        address TEXT,
        status VARCHAR(50) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL
    )");
    
    $pdo->exec("CREATE TABLE reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        rating INT DEFAULT 5,
        comment TEXT NOT NULL,
        approved BOOLEAN DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Добавляем ВАШИ 30 товаров (без админа!)
    $pdo->exec("INSERT INTO products (name, description, price, image, stock, fortune) VALUES
        ('Классический набор', '5 ароматных печений с предсказаниями', 290, 'assets/images/classic.jpg', 100, 'Удача улыбнётся вам сегодня!'),
        ('Набор \"Сюрприз\"', '10 печений с неожиданными предсказаниями', 490, 'assets/images/surprise.jpg', 75, 'Вас ждёт приятный сюрприз!'),
        ('Особенный набор', '20 печений с эксклюзивными предсказаниями', 890, 'assets/images/special.jpg', 50, 'Внутренняя гармония уже близка'),
        ('Для компании', '50 печений для офиса или вечеринки', 1890, 'assets/images/company.jpg', 30, 'Поделитесь радостью с близкими'),
        ('Семейный набор', '15 печений для уютного чаепития', 690, 'assets/images/family.jpg', 80, 'Семейное тепло согревает сердце'),
        ('Мини-набор', '3 печенья для пробы', 190, 'assets/images/mini.jpg', 200, 'Маленький шаг к большому счастью'),
        ('Новогодний набор', 'Праздничное печенье с зимними предсказаниями', 690, 'assets/images/newyear.jpg', 60, 'Новый год принесёт чудеса!'),
        ('Свадебный набор', 'Романтические предсказания для молодожёнов', 990, 'assets/images/wedding.jpg', 40, 'Любовь будет вечной'),
        ('Набор на 8 Марта', 'Нежные предсказания для прекрасных дам', 790, 'assets/images/march8.jpg', 55, 'Вы прекрасны и неповторимы'),
        ('Набор на 23 Февраля', 'Мужественные предсказания для защитников', 790, 'assets/images/feb23.jpg', 55, 'Сила и честь всегда с вами'),
        ('Пасхальный набор', 'Светлые предсказания в пасхальной тематике', 590, 'assets/images/easter.jpg', 45, 'Пусть в душе царит покой'),
        ('День Рождения', 'Именной набор с персональными пожеланиями', 890, 'assets/images/birthday.jpg', 35, 'С днём рождения!'),
        ('Хэллоуинский набор', 'Мистические предсказания для любителей острых ощущений', 690, 'assets/images/halloween.jpg', 40, 'Тьма скрывает удивительные тайны'),
        ('Премиум бокс', 'Печенье в деревянной шкатулке с чайным сбором', 1490, 'assets/images/premium.jpg', 25, 'Вы достойны самого лучшего'),
        ('Детский набор', 'Весёлые предсказания и яркая упаковка', 350, 'assets/images/kids.jpg', 80, 'Мечты сбываются!'),
        ('Люкс набор', 'Печенье в шёлковом мешочке с открыткой', 1990, 'assets/images/luxury.jpg', 15, 'Роскошь в каждом мгновении'),
        ('Корпоративный набор', 'Брендированное печенье с логотипом компании', 2990, 'assets/images/corporate.jpg', 20, 'Успех сопутствует вашему бизнесу'),
        ('Набор с чаем', 'Печенье + авторский чайный сбор', 1090, 'assets/images/tea.jpg', 40, 'Чайная церемония с предсказаниями'),
        ('Набор с мёдом', 'Печенье + баночка натурального мёда', 1190, 'assets/images/honey.jpg', 35, 'Сладость жизни в каждой детали'),
        ('Романтичный набор', 'Для двоих с любовными предсказаниями', 690, 'assets/images/romantic.jpg', 50, 'Любовь витает в воздухе'),
        ('Студенческий набор', 'Весёлые предсказания перед экзаменами', 490, 'assets/images/students.jpg', 70, 'Удача на вашей стороне'),
        ('Набор путешественника', 'Предсказания о новых открытиях', 590, 'assets/images/travel.jpg', 65, 'Новые горизонты ждут вас'),
        ('Набор для йоги', 'Медитативные предсказания', 690, 'assets/images/yoga.jpg', 45, 'Гармония внутри вас'),
        ('Кофейный набор', 'Печенье к утреннему кофе', 390, 'assets/images/coffee.jpg', 90, 'Доброе утро начинается с кофе'),
        ('Спортивный набор', 'Мотивирующие предсказания', 590, 'assets/images/sport.jpg', 60, 'Ваша сила в постоянстве'),
        ('Веган классический', 'Растительное печенье без глютена', 490, 'assets/images/vegan.jpg', 40, 'Забота о себе и природе'),
        ('Веган фруктовый', 'С натуральными фруктовыми начинками', 590, 'assets/images/vegan_fruit.jpg', 35, 'Яркие вкусы натуральной жизни'),
        ('Веган ореховый', 'С миндалём, грецкими орехами и кешью', 690, 'assets/images/vegan_nut.jpg', 30, 'Сила и энергия природы'),
        ('Веган шоколадный', 'С какао-маслом и тёмным шоколадом', 690, 'assets/images/vegan_chocolate.jpg', 35, 'Наслаждение без компромиссов'),
        ('Лимонный набор', 'Свежее печенье с лимонной цедрой', 390, 'assets/images/lemon.jpg', 60, 'Освежающие перемены на горизонте')");
    
    echo "<!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'><title>Установка БД</title>
    <style>
        body { font-family: 'Montserrat', sans-serif; background: #FDF8F2; text-align: center; padding: 50px; }
        .success { background: #d4edda; color: #155724; padding: 40px; border-radius: 20px; max-width: 500px; margin: 0 auto; }
        .btn { display: inline-block; background: #C49A6C; color: white; padding: 12px 30px; border-radius: 8px; text-decoration: none; margin: 10px; }
    </style>
    </head>
    <body>
        <div class='success'>
            <h1>✅ База данных создана!</h1>
            <p>📦 30 товаров добавлено</p>
            <p><strong>⚠️ Важно:</strong> Первый зарегистрированный пользователь получит права администратора!</p>
            <p>1. Нажмите 👤 → Регистрация<br>2. Заполните форму<br>3. После входа вы получите доступ к админ-панели</p>
            <a href='index.html' class='btn'>На главную</a>
        </div>
    </body>
    </html>";
    
} catch(PDOException $e) {
    echo "<h1 style='color:red;text-align:center;margin-top:50px;'>❌ Ошибка: " . $e->getMessage() . "</h1>";
}
?>