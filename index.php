<?php
session_start();

require __DIR__ . '/data.php';
require __DIR__ . '/db.php';

$pdo = db();
$message = '';
$errors = [];
$keyword = trim($_GET['keyword'] ?? '');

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
        $haystack = ($product['name'] ?? '') . ' ' . ($product['category'] ?? '') . ' ' . ($product['description'] ?? '');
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
    <title><?= h($site['name']) ?> - 定制沙发与全屋常用家私</title>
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
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="展开导航">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="#products">产品</a></li>
                <li class="nav-item"><a class="nav-link" href="#custom-process">定制流程</a></li>
                <li class="nav-item"><a class="nav-link" href="#space-solutions">空间搭配</a></li>
                <li class="nav-item"><a class="nav-link" href="#materials">材质工艺</a></li>
                <li class="nav-item"><a class="nav-link" href="#store">门店</a></li>
                <li class="nav-item"><a class="nav-link cart-link" href="cart.php">清单 <span class="cart-count">0</span></a></li>
                <li class="nav-item"><button class="btn btn-outline-dark ms-lg-2" type="button" data-bs-toggle="modal" data-bs-target="#registerModal">注册</button></li>
                <li class="nav-item"><a class="nav-link" href="admin.php">后台</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
    <section class="hero-showroom">
        <div class="hero-media">
            <img src="<?= h($carousel[0]['image']) ?>" alt="千色家私展厅沙发与客厅搭配">
        </div>
        <div class="hero-shade"></div>
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">本地家私展厅 · 定制沙发重点业务</p>
                <h1><?= h($carousel[0]['title']) ?></h1>
                <p class="hero-lead"><?= h($carousel[0]['subtitle']) ?></p>
                <div class="hero-actions">
                    <a class="btn btn-light btn-lg" href="#products">先看产品</a>
                    <a class="btn btn-outline-light btn-lg" href="#custom-process">了解定制流程</a>
                </div>
            </div>
            <aside class="hero-panel" aria-label="门店服务摘要">
                <span>展厅服务</span>
                <strong>看样 · 量尺 · 报价 · 送装</strong>
                <p><?= h($site['address']) ?></p>
            </aside>
        </div>
    </section>

    <section class="section intro-band" id="services">
        <div class="container">
            <div class="intro-grid">
                <?php foreach ($servicePromises as $index => $promise): ?>
                    <article class="intro-item">
                        <span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <p><?= h($promise) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section" id="products">
        <div class="container">
            <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
            <?php if ($errors): ?><div class="alert alert-danger"><?= h(implode(' ', $errors)) ?></div><?php endif; ?>
            <div class="section-head split-head">
                <div>
                    <p class="eyebrow dark">产品清单</p>
                    <h2>先看款式，再加入清单统一咨询</h2>
                    <p class="muted">清单会保存在浏览器里，可到购物车页面一次性提交尺寸、预算和送装地址。</p>
                </div>
                <form class="search-form" method="get" action="#products">
                    <label class="visually-hidden" for="keyword">搜索产品</label>
                    <input class="form-control" id="keyword" name="keyword" value="<?= h($keyword) ?>" placeholder="搜索沙发、餐桌、衣柜">
                    <button class="btn btn-dark" type="submit">搜索</button>
                </form>
            </div>
            <div class="category-tabs" aria-label="产品分类筛选">
                <button type="button" class="active" data-filter="all">全部</button>
                <?php foreach ($categories as $key => $category): ?>
                    <button type="button" data-filter="<?= h($key) ?>"><?= h($category['name']) ?></button>
                <?php endforeach; ?>
            </div>
            <div class="row g-4 product-grid">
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
                                        data-image="<?= h($product['image']) ?>">加入清单</button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="cart-note">
                <span>已选商品会自动保存到浏览器清单。</span>
                <a class="btn btn-outline-dark" href="cart.php">去购物车多选提交</a>
            </div>
        </div>
    </section>

    <section class="section process-section" id="custom-process">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow dark">定制流程</p>
                <h2>定制沙发不靠猜，按户型一步步确认</h2>
            </div>
            <div class="process-grid">
                <?php foreach ($customSteps as $index => $step): ?>
                    <article class="process-card">
                        <span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <h3><?= h($step['title']) ?></h3>
                        <p><?= h($step['text']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section" id="space-solutions">
        <div class="container">
            <div class="section-head split-head">
                <div>
                    <p class="eyebrow dark">空间搭配</p>
                    <h2>按客厅、卧室、餐厅来选，更容易配成一套</h2>
                </div>
                <p class="muted head-note">适合新房置办、旧房换新，也适合带着户型图到店快速沟通。</p>
            </div>
            <div class="row g-4">
                <?php foreach ($spaceSolutions as $solution): ?>
                    <div class="col-md-4">
                        <article class="solution-card">
                            <img src="<?= h($solution['image']) ?>" alt="<?= h($solution['title']) ?>">
                            <div>
                                <h3><?= h($solution['title']) ?></h3>
                                <p><?= h($solution['summary']) ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section material-section" id="materials">
        <div class="container">
            <div class="material-layout">
                <div>
                    <p class="eyebrow dark">材质与工艺</p>
                    <h2>家私好不好用，细节要能摸得到、问得清</h2>
                    <p class="muted">页面先展示选购关注点，门店可继续替换为真实面料、框架和五金细节照片。</p>
                    <a class="btn btn-dark btn-lg" href="#store">到店看样</a>
                </div>
                <div class="material-grid">
                    <?php foreach ($materials as $material): ?>
                        <article class="material-card">
                            <h3><?= h($material['name']) ?></h3>
                            <p><?= h($material['text']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="installations">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow dark">客户实景</p>
                <h2>把产品放进家里，效果更直观</h2>
                <p class="muted">后续把客户家实拍图放到 `assets/images` 并替换图片路径即可。</p>
            </div>
            <div class="row g-4">
                <?php foreach ($installations as $case): ?>
                    <div class="col-md-6 col-xl-4">
                        <article class="installed-card">
                            <img src="<?= h($case['image']) ?>" alt="<?= h($case['title']) ?>">
                            <div>
                                <span><?= h($case['category']) ?></span>
                                <h3><?= h($case['title']) ?></h3>
                                <p><?= h($case['text']) ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section store-section" id="store">
        <div class="container">
            <div class="store-layout">
                <div class="store-copy">
                    <p class="eyebrow dark">到店服务</p>
                    <h2><?= h($site['name']) ?></h2>
                    <p class="address-line"><?= h($site['address']) ?></p>
                    <dl class="store-meta">
                        <div><dt>电话</dt><dd><?= h($site['phone']) ?></dd></div>
                        <div><dt>微信</dt><dd><?= h($site['wechat']) ?></dd></div>
                        <div><dt>营业时间</dt><dd><?= h($site['hours']) ?></dd></div>
                    </dl>
                </div>
                <div class="store-card">
                    <?php foreach ($storeHighlights as $highlight): ?>
                        <div><?= h($highlight) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="store-map-card">
                <iframe class="map-frame" title="千色家私地图" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=%E5%B9%BF%E4%B8%9C%E7%9C%81%E6%83%A0%E5%B7%9E%E5%B8%82%E9%BE%99%E9%97%A8%E5%8E%BF%E9%BE%99%E5%9F%8E%E8%A1%97%E9%81%93%E8%A5%BF%E6%9E%97%E8%B7%AF195-8%E5%8F%B7%20%E5%8D%83%E8%89%B2%E5%AE%B6%E7%A7%81&output=embed"></iframe>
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
        <span>&copy; <?= date('Y') ?> <?= h($site['name']) ?>. All rights reserved.</span>
        <span><?= h($site['address']) ?></span>
    </div>
</footer>
<script src="https://cdn.bootcdn.net/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/cart.js"></script>
</body>
</html>
