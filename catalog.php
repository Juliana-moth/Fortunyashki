<?php
require_once 'db.php';
session_start();

$stmt = $pdo->query("SELECT * FROM products ORDER BY id");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог — Фортуняшки</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/catalog.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <div class="container">
            <div class="logo"><img src="assets/images/logo.svg" alt="Фортуняшки" onerror="this.src='https://via.placeholder.com/60x60?text=🍪'"><span>Фортуняшки</span></div>
            <nav><a href="index.html">Главная</a><a href="catalog.php" class="active">Наборы</a><a href="index.html#about">О нас</a><a href="index.html#reviews">Отзывы</a><a href="index.html#contacts">Контакты</a></nav>
            <div class="header-actions"><a href="cart.html" class="cart-icon">🛒<span id="cartCount">0</span></a><a href="profile.html" class="profile-icon" id="profileLink">👤</a><button class="mobile-menu-btn">☰</button></div>
        </div>
    </header>

    <main>
        <section class="catalog-header"><div class="container"><h1>Наши наборы</h1><p>Выберите печенье, которое принесёт удачу и хорошее настроение</p><p class="products-count">🍪 Всего наборов: <?= count($products) ?></p></div></section>
        <section class="catalog-content"><div class="container">
            <div class="catalog-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="<?= htmlspecialchars($product['image'] ?: 'https://via.placeholder.com/300x250?text=🍪') ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image" onerror="this.src='https://via.placeholder.com/300x250?text=🍪'">
                    <div class="product-info">
                        <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                        <p class="product-desc"><?= htmlspecialchars(mb_substr($product['description'], 0, 80)) ?>...</p>
                        <div class="product-stock">🍪 В наличии: <?= $product['stock'] ?> шт.</div>
                        <div class="product-price"><?= number_format($product['price'], 0, '.', ' ') ?> ₽</div>
                        <div class="product-fortune">🔮 <?= htmlspecialchars($product['fortune'] ?? 'Пусть удача будет с вами!') ?></div>
                        <button class="add-to-cart" onclick="addToCart(<?= $product['id'] ?>)">В корзину</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div></section>
    </main>

    <footer><div class="container"><div class="footer-content"><div class="footer-logo"><span>Фортуняшки</span><p>Печенье с предсказаниями ручной работы</p></div><div class="footer-links"><a href="index.html">Главная</a><a href="catalog.php">Каталог</a><a href="index.html#about">О нас</a><a href="index.html#reviews">Отзывы</a></div><div class="footer-links"><a href="#">Политика</a><a href="#">Доставка</a><a href="#">Оферта</a></div></div><div class="footer-bottom"><p>© 2026 Фортуняшки. «Съел печенье — поймал везение»</p></div></div></footer>

    <script src="assets/js/common.js"></script>
    <script src="assets/js/catalog.js"></script>
</body>
</html>