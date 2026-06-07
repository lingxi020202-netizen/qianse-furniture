<?php
session_start();

require __DIR__ . '/data.php';
require __DIR__ . '/db.php';

$pdo = db();
$message = '';
$errors = [];
$keyword = '';

function visible_products(?PDO $pdo, array $fallbackProducts, string $keyword): array
{
    if ($pdo instanceof PDO) {
        $sql = 'SELECT category, name, price, image, description FROM products WHERE is_active = 1';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' AND (name LIKE :keyword OR description LIKE :keyword OR category LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }
        $sql .= ' ORDER BY id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        if ($rows) {
            return $rows;
        }
    }

    return array_values(array_filter($fallbackProducts, function (array $product) use ($keyword): bool {
        $haystack = $product['name'] . ' ' . $product['category'];
        return $keyword === '' || mb_stripos($haystack, $keyword, 0, 'UTF-8') !== false;
    }));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_name'] ?? '') === 'register') {
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = '请填写姓名。';
    }
    if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
        $errors[] = '请填写正确的手机号码。';
    }
    if (mb_strlen($password, 'UTF-8') < 6) {
        $errors[] = '密码至少 6 位。';
    }
    if (!$pdo) {
        $errors[] = '数据库暂未连接，部署后请先导入 database.sql 并配置 config.php。';
    }

    if (!$errors && $pdo) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name, mobile, password_hash) VALUES (:name, :mobile, :password_hash)');
            $stmt->execute([
                'name' => $name,
                'mobile' => $mobile,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['mobile'] = $mobile;
            $message = '注册成功，现在可以继续浏览或进入购物车提交需求。';
        } catch (Throwable $exception) {
            $errors[] = '该手机号可能已经注册，请更换手机号或直接进入购物车提交需求。';
        }
    }
}

$shownProducts = visible_products($pdo, $products, $keyword);
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($site['name']) ?>主营定制沙发、床和床垫、餐桌餐椅、电视柜、衣柜，门店位于<?= h($site['address']) ?>。">
    <title><?= h($site['name']) ?> - 定制沙发与常用家具</title>
    <link href="https://cdn.bootcdn.net/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white fixed-top border-bottom">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><?= h($site['brand']) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="展开导航">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="#products">产品</a></li>
                <li class="nav-item"><a class="nav-link" href="#custom-sofa">定制沙发</a></li>
                <li class="nav-item"><a class="nav-link" href="#store">门店</a></li>
                <li class="nav-item"><a class="nav-link cart-link" href="cart.php">购物车 <span class="cart-count">0</span></a></li>
                <li class="nav-item"><a class="nav-link" href="data-view.php">数据展示</a></li>
                <li class="nav-item"><button class="btn btn-outline-dark ms-lg-2" type="button" data-bs-toggle="modal" data-bs-target="#registerModal">注册</button></li>
                <li class="nav-item"><a class="nav-link" href="admin.php">后台</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
    <section class="hero-carousel">
        <div id="topCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <?php foreach ($carousel as $index => $item): ?>
                    <button type="button" data-bs-target="#topCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>" aria-label="第 <?= $index + 1 ?> 张"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($carousel as $index => $item): ?>
                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                        <img src="<?= h($item['image']) ?>" class="hero-img" alt="<?= h($item['title']) ?>">
                        <div class="hero-overlay"></div>
                        <div class="container hero-content">
                            <p class="eyebrow"><?= h($site['tagline']) ?></p>
                            <h1><?= h($item['title']) ?></h1>
                            <p class="lead"><?= h($item['subtitle']) ?></p>
                            <div class="d-flex flex-wrap gap-3">
                                <a class="btn btn-light btn-lg" href="#products">先看产品</a>
                                <button class="btn btn-outline-light btn-lg" type="button" data-bs-toggle="modal" data-bs-target="#registerModal">注册后下单</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#topCarousel" data-bs-slide="prev" aria-label="上一张">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#topCarousel" data-bs-slide="next" aria-label="下一张">
                <span class="carousel-control-next-icon"></span>
            </button>
        </div>
    </section>

    <section class="section compact" id="products">
        <div class="container">
            <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
            <?php if ($errors): ?><div class="alert alert-danger"><?= h(implode(' ', $errors)) ?></div><?php endif; ?>
            <div class="section-head row align-items-end g-3">
                <div class="col-lg-7">
                    <p class="eyebrow dark">主营业务</p>
                    <h2>先预览产品，再加入购物车</h2>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <span class="status-pill"><?= $pdo ? '数据库已连接' : '预览模式：数据库未连接' ?></span>
                </div>
            </div>
            <div class="category-tabs">
                <button type="button" class="active" data-filter="all">全部</button>
                <?php foreach ($categories as $key => $category): ?>
                    <button type="button" data-filter="<?= h($key) ?>"><?= h($category['name']) ?></button>
                <?php endforeach; ?>
            </div>
            <div class="row g-4 mt-2">
                <?php foreach ($shownProducts as $product): ?>
                    <div class="col-md-6 col-xl-4 product-item" data-category="<?= h($product['category']) ?>">
                        <article class="product-card">
                            <img src="<?= h($product['image']) ?>" alt="<?= h($product['name']) ?>">
                            <div class="product-body">
                                <span class="product-tag"><?= h(category_name($categories, $product['category'])) ?></span>
                                <h3><?= h($product['name']) ?></h3>
                                <p><?= h($product['description'] ?? $categories[$product['category']]['summary'] ?? '') ?></p>
                                <div class="product-actions">
                                    <strong><?= h($product['price']) ?></strong>
                                    <button class="btn btn-dark add-cart" type="button"
                                        data-name="<?= h($product['name']) ?>"
                                        data-category="<?= h($product['category']) ?>"
                                        data-category-name="<?= h(category_name($categories, $product['category'])) ?>"
                                        data-price="<?= h($product['price']) ?>"
                                        data-image="<?= h($product['image']) ?>">加入购物车</button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="cart-note">
                <span>已选商品会自动保存到浏览器购物车。</span>
                <a class="btn btn-outline-dark" href="cart.php">去购物车多选提交</a>
            </div>
        </div>
    </section>

    <section class="section feature-band" id="custom-sofa">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <img class="feature-image" src="<?= h($categories['custom-sofa']['image']) ?>" alt="定制沙发">
                </div>
                <div class="col-lg-6">
                    <p class="eyebrow dark">重点板块</p>
                    <h2>定制沙发是门店核心业务</h2>
                    <p class="muted">客户可以先浏览样式，喜欢的款式加入购物车，再到购物车里多选后统一提交尺寸、预算、联系电话和参考说明。</p>
                    <div class="sofa-points">
                        <span>按尺寸</span>
                        <span>按面料</span>
                        <span>按颜色</span>
                        <span>按户型</span>
                    </div>
                    <a class="btn btn-dark btn-lg mt-4" href="cart.php">进入购物车</a>
                </div>
            </div>
        </div>
    </section>

    <section class="section installed-section" id="store">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow dark">客户家实景</p>
                <h2>产品放进客户家里的实际效果</h2>
                <p class="muted">这里展示真实交付后的摆放效果。后续把客户家里的实拍图放到 assets/images，替换下面图片路径即可。</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-xl-4">
                    <article class="installed-card">
                        <img src="assets/images/hero-furniture.png" alt="客户客厅定制沙发实景">
                        <div>
                            <span>定制沙发</span>
                            <h3>龙城街道客户客厅</h3>
                            <p>按客厅宽度定制直排沙发，搭配茶几和电视柜，颜色偏浅灰耐看。</p>
                        </div>
                    </article>
                </div>
                <div class="col-md-6 col-xl-4">
                    <article class="installed-card">
                        <img src="assets/images/hero-furniture.png" alt="客户卧室床和床垫实景">
                        <div>
                            <span>床和床垫</span>
                            <h3>新房主卧搭配</h3>
                            <p>软包床搭配床垫，适合新房卧室，现场按空间预留床头柜位置。</p>
                        </div>
                    </article>
                </div>
                <div class="col-md-6 col-xl-4">
                    <article class="installed-card">
                        <img src="assets/images/hero-furniture.png" alt="客户餐厅餐桌餐椅实景">
                        <div>
                            <span>餐桌餐椅</span>
                            <h3>家庭餐厅配置</h3>
                            <p>岩板餐桌搭配六张餐椅，适合一家人日常用餐和亲友聚餐。</p>
                        </div>
                    </article>
                </div>
            </div>
            <div class="store-map-card">
                <iframe class="map-frame" title="千色家私谷歌地图" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=%E5%B9%BF%E4%B8%9C%E7%9C%81%E6%83%A0%E5%B7%9E%E5%B8%82%E9%BE%99%E9%97%A8%E5%8E%BF%E9%BE%99%E5%9F%8E%E8%A1%97%E9%81%93%E8%A5%BF%E6%9E%97%E8%B7%AF195-8%E5%8F%B7%20%E5%8D%83%E8%89%B2%E5%AE%B6%E7%A7%81&output=embed"></iframe>
                <div class="map-info">
                    <p class="eyebrow dark">到店导航</p>
                    <h3><?= h($site['name']) ?></h3>
                    <dl>
                        <div><dt>地址</dt><dd>广东省惠州市龙门县龙城街道西林路195-8号 <?= h($site['name']) ?></dd></div>
                        <div><dt>营业时间</dt><dd><?= h($site['hours']) ?></dd></div>
                        <div><dt>电话</dt><dd><?= h($site['phone']) ?></dd></div>
                        <div><dt>微信</dt><dd><?= h($site['wechat']) ?></dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <section class="section store-section legacy-store-section">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-lg-6">
                    <p class="eyebrow dark">门店环境与地址</p>
                    <h2><?= h($site['name']) ?></h2>
                    <p class="address-line"><?= h($site['address']) ?></p>
                    <p class="muted">下方图片位置用于展示门店环境，后续把店内实拍图放到 `assets/images` 并替换数据里的图片路径即可。</p>
                    <div class="store-meta">
                        <span>电话：<?= h($site['phone']) ?></span>
                        <span>微信：<?= h($site['wechat']) ?></span>
                        <span>营业时间：<?= h($site['hours']) ?></span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img class="store-image" src="assets/images/hero-furniture.png" alt="千色家私门店环境">
                    <div class="store-card">
                        <?php foreach ($storeHighlights as $highlight): ?>
                            <div><?= h($highlight) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content app-form modal-form" method="post">
            <input type="hidden" name="form_name" value="register">
            <div class="modal-header">
                <div>
                    <p class="eyebrow dark mb-1">用户注册</p>
                    <h2 class="modal-title" id="registerTitle">注册后可提交购物车需求</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body">
                <label>姓名<input class="form-control" name="name" value="<?= h($_SESSION['user_name'] ?? '') ?>" required></label>
                <label>手机号<input class="form-control" name="mobile" value="<?= h($_SESSION['mobile'] ?? '') ?>" required pattern="^1[3-9]\d{9}$"></label>
                <label>密码<input class="form-control" type="password" name="password" minlength="6" required></label>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-dark" type="button" data-bs-dismiss="modal">先预览</button>
                <button class="btn btn-dark" type="submit">注册用户</button>
            </div>
        </form>
    </div>
</div>

<footer class="footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-3">
        <span>© <?= date('Y') ?> <?= h($site['name']) ?>. All rights reserved.</span>
        <span><?= h($site['address']) ?></span>
    </div>
</footer>
<script src="https://cdn.bootcdn.net/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/cart.js"></script>
</body>
</html>
