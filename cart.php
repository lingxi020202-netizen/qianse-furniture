<?php
session_start();

require __DIR__ . '/data.php';
require __DIR__ . '/db.php';

$pdo = db();
$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_name'] ?? '') === 'cart_order') {
    $name = trim($_POST['customer_name'] ?? ($_SESSION['user_name'] ?? ''));
    $mobile = trim($_POST['mobile'] ?? ($_SESSION['mobile'] ?? ''));
    $budget = trim($_POST['budget'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $selectedItems = trim($_POST['selected_items'] ?? '');

    if ($name === '') {
        $errors[] = '请填写客户姓名。';
    }
    if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
        $errors[] = '请填写正确的联系电话。';
    }
    if ($selectedItems === '') {
        $errors[] = '请至少勾选一个清单商品。';
    }
    if ($requirements === '') {
        $errors[] = '请填写尺寸、风格、送装或定制说明。';
    }
    if (!$pdo) {
        $errors[] = '数据库暂未连接，订单无法保存。部署后请先导入 database.sql 并配置 config.php。';
    }

    if (!$errors && $pdo) {
        $stmt = $pdo->prepare(
            'INSERT INTO orders (user_id, customer_name, mobile, category, budget, address, requirements) VALUES (:user_id, :customer_name, :mobile, :category, :budget, :address, :requirements)'
        );
        $stmt->execute([
            'user_id' => $_SESSION['user_id'] ?? null,
            'customer_name' => $name,
            'mobile' => $mobile,
            'category' => 'cart',
            'budget' => $budget,
            'address' => $address,
            'requirements' => "清单商品：\n" . $selectedItems . "\n\n客户说明：\n" . $requirements,
        ]);
        $message = '清单需求已保存，门店会根据您勾选的商品和联系电话跟进。';
    }
}
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>购物清单 - <?= h($site['name']) ?></title>
    <link href="https://cdn.bootcdn.net/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top site-nav">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <span class="brand-mark">QS</span>
            <span><?= h($site['brand']) ?></span>
        </a>
        <div class="ms-auto d-flex gap-3 align-items-center">
            <a class="nav-link" href="index.php#products">继续选购</a>
            <span class="cart-link">清单 <span class="cart-count">0</span></span>
        </div>
    </div>
</nav>

<main class="cart-page">
    <section class="section">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow dark">购物清单</p>
                <h1>勾选商品后提交需求</h1>
                <p class="muted">把喜欢的款式统一提交给门店，方便后续按尺寸、预算和送装地址跟进。</p>
            </div>
            <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
            <?php if ($errors): ?><div class="alert alert-danger"><?= h(implode(' ', $errors)) ?></div><?php endif; ?>
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="cart-panel">
                        <div class="cart-toolbar">
                            <label><input type="checkbox" id="selectAllCart" checked> 全选</label>
                            <button class="btn btn-outline-dark btn-sm" type="button" id="clearCart">清空清单</button>
                        </div>
                        <div id="cartItems" class="cart-list"></div>
                        <p class="muted empty-cart" id="emptyCart">清单暂无商品，请先回到首页添加。</p>
                    </div>
                </div>
                <div class="col-lg-5">
                    <form class="app-form" method="post" id="cartOrderForm">
                        <input type="hidden" name="form_name" value="cart_order">
                        <input type="hidden" name="selected_items" id="selectedItems">
                        <h2>客户信息</h2>
                        <label>客户姓名<input class="form-control" name="customer_name" value="<?= h($_SESSION['user_name'] ?? '') ?>" required></label>
                        <label>联系电话<input class="form-control" name="mobile" value="<?= h($_SESSION['mobile'] ?? '') ?>" required pattern="^1[3-9]\d{9}$"></label>
                        <label>预算范围<input class="form-control" name="budget" placeholder="例如 3000-8000 元"></label>
                        <label>送装地址<input class="form-control" name="address" placeholder="小区、楼层、电梯情况"></label>
                        <label>需求说明<textarea class="form-control" name="requirements" rows="5" required placeholder="例如：沙发需要 L 型，客厅宽 3.6 米，偏灰色科技布。"></textarea></label>
                        <button class="btn btn-dark btn-lg" type="submit">提交选中商品需求</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-3">
        <span>&copy; <?= date('Y') ?> <?= h($site['name']) ?>. All rights reserved.</span>
        <span><?= h($site['address']) ?></span>
    </div>
</footer>
<script src="assets/js/cart-page.js"></script>
</body>
</html>
