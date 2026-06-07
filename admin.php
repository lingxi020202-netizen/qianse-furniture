<?php
session_start();

require __DIR__ . '/data.php';
require __DIR__ . '/db.php';

$pdo = db();
$config = require __DIR__ . '/config.php';
$errors = [];
$message = '';

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged_in']);
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_name'] ?? '') === 'admin_login') {
    if (hash_equals($config['admin']['password'], $_POST['password'] ?? '')) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    }
    $errors[] = '后台密码不正确。';
}

$isAdmin = !empty($_SESSION['admin_logged_in']);

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_name'] ?? '') === 'product') {
    if (!$pdo) {
        $errors[] = '数据库未连接，无法保存产品。';
    } else {
        $category = trim($_POST['category'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $image = trim($_POST['image'] ?? 'assets/images/hero-furniture.png');
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $price === '' || $category === '') {
            $errors[] = '请填写产品分类、名称和价格。';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO products (category, name, price, image, description) VALUES (:category, :name, :price, :image, :description)');
            $stmt->execute([
                'category' => $category,
                'name' => $name,
                'price' => $price,
                'image' => $image,
                'description' => $description,
            ]);
            $message = '产品已添加。';
        }
    }
}

$orders = [];
$users = [];
$dbProducts = [];
if ($isAdmin && $pdo) {
    $users = $pdo->query('SELECT id, name, mobile, created_at FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
    $orders = $pdo->query(
        'SELECT orders.*, users.name AS registered_name, users.mobile AS registered_mobile
         FROM orders
         LEFT JOIN users ON users.id = orders.user_id
         ORDER BY orders.id DESC
         LIMIT 100'
    )->fetchAll();
    $dbProducts = $pdo->query('SELECT * FROM products ORDER BY id DESC LIMIT 100')->fetchAll();
}
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>后台管理 - <?= h($site['name']) ?></title>
    <link href="https://cdn.bootcdn.net/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="admin-body">
<main class="admin-shell">
    <div class="admin-header">
        <div>
            <p class="eyebrow dark">后台管理</p>
            <h1><?= h($site['name']) ?></h1>
        </div>
        <a class="btn btn-outline-dark" href="index.php">返回首页</a>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= h(implode(' ', $errors)) ?></div><?php endif; ?>

    <?php if (!$isAdmin): ?>
        <form class="app-form admin-login" method="post">
            <input type="hidden" name="form_name" value="admin_login">
            <h2>登录后台</h2>
            <p class="muted">默认密码在 `config.php` 中修改，部署时建议使用环境变量 `ADMIN_PASSWORD`。</p>
            <label>后台密码<input class="form-control" type="password" name="password" required></label>
            <button class="btn btn-dark btn-lg" type="submit">登录</button>
        </form>
    <?php else: ?>
        <div class="admin-actions">
            <span class="status-pill"><?= $pdo ? '数据库已连接' : '数据库未连接' ?></span>
            <span class="status-pill">注册用户 <?= count($users) ?></span>
            <span class="status-pill">订单 <?= count($orders) ?></span>
            <a class="btn btn-outline-dark" href="admin.php?logout=1">退出登录</a>
        </div>

        <section class="admin-panel">
            <h2>添加产品图片和价格</h2>
            <form class="app-form" method="post">
                <input type="hidden" name="form_name" value="product">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label>分类
                            <select class="form-select" name="category" required>
                                <?php foreach ($categories as $key => $category): ?>
                                    <option value="<?= h($key) ?>"><?= h($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="col-md-4"><label>产品名称<input class="form-control" name="name" required></label></div>
                    <div class="col-md-4"><label>价格<input class="form-control" name="price" required placeholder="例如 2680 元起"></label></div>
                    <div class="col-12"><label>图片路径<input class="form-control" name="image" value="assets/images/hero-furniture.png" required></label></div>
                    <div class="col-12"><label>产品说明<textarea class="form-control" name="description" rows="3"></textarea></label></div>
                </div>
                <button class="btn btn-dark mt-3" type="submit">保存产品</button>
            </form>
        </section>

        <section class="admin-panel">
            <h2>用户注册表</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>ID</th><th>姓名</th><th>手机号</th><th>注册时间</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= h((string) $user['id']) ?></td>
                            <td><?= h($user['name']) ?></td>
                            <td><?= h($user['mobile']) ?></td>
                            <td><?= h($user['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?><tr><td colspan="4" class="text-muted">暂无注册用户，或数据库未连接。</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-panel">
            <h2>最新订单需求</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>时间</th><th>客户</th><th>注册用户</th><th>电话</th><th>分类</th><th>预算</th><th>地址</th><th>需求</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= h($order['created_at']) ?></td>
                            <td><?= h($order['customer_name']) ?></td>
                            <td><?= h($order['registered_name'] ?: '未绑定注册用户') ?></td>
                            <td><?= h($order['mobile']) ?></td>
                            <td><?= h(category_name($categories, $order['category'])) ?></td>
                            <td><?= h($order['budget']) ?></td>
                            <td><?= h($order['address']) ?></td>
                            <td><?= h($order['requirements']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$orders): ?><tr><td colspan="8" class="text-muted">暂无订单，或数据库未连接。</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-panel">
            <h2>产品列表</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>分类</th><th>名称</th><th>价格</th><th>图片路径</th><th>说明</th></tr></thead>
                    <tbody>
                    <?php foreach ($dbProducts as $product): ?>
                        <tr>
                            <td><?= h(category_name($categories, $product['category'])) ?></td>
                            <td><?= h($product['name']) ?></td>
                            <td><?= h($product['price']) ?></td>
                            <td><?= h($product['image']) ?></td>
                            <td><?= h($product['description'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$dbProducts): ?><tr><td colspan="5" class="text-muted">暂无产品，或数据库未连接。</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
