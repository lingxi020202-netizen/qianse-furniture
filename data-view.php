<?php
require __DIR__ . '/data.php';
require __DIR__ . '/db.php';

$pdo = db();
$users = [];
$orders = [];
$error = '';

if ($pdo instanceof PDO) {
    try {
        $users = $pdo->query('SELECT id, name, mobile, created_at FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
        $orders = $pdo->query(
            'SELECT orders.id, orders.customer_name, orders.mobile, orders.category, orders.budget,
                    orders.address, orders.requirements, orders.status, orders.created_at,
                    users.name AS registered_name
             FROM orders
             LEFT JOIN users ON users.id = orders.user_id
             ORDER BY orders.id DESC
             LIMIT 100'
        )->fetchAll();
    } catch (Throwable $exception) {
        $error = '读取数据失败，请确认已经导入 database.sql。';
    }
} else {
    $error = '数据库暂未连接，请先配置 config.php。';
}
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>数据展示 - <?= h($site['name']) ?></title>
    <link href="https://cdn.bootcdn.net/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f6f7f9;
            color: #1f2328;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Microsoft YaHei", sans-serif;
        }

        .page-shell {
            max-width: 1180px;
            margin: 0 auto;
            padding: 32px 16px 48px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .topbar h1 {
            margin: 0;
            font-size: clamp(24px, 4vw, 34px);
            font-weight: 800;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .summary-item,
        .data-panel {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .summary-item {
            padding: 16px;
        }

        .summary-item span {
            display: block;
            color: #667085;
            font-size: 14px;
        }

        .summary-item strong {
            display: block;
            margin-top: 6px;
            font-size: 28px;
        }

        .data-panel {
            margin-top: 18px;
            overflow: hidden;
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-bottom: 1px solid #e5e7eb;
        }

        .panel-head h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 750;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            white-space: nowrap;
            color: #667085;
            font-weight: 650;
            background: #fafafa;
        }

        .requirement-cell {
            min-width: 260px;
            white-space: pre-wrap;
        }

        @media (max-width: 720px) {
            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<main class="page-shell">
    <div class="topbar">
        <div>
            <h1>注册用户与订单展示</h1>
            <div class="text-muted mt-1"><?= h($site['name']) ?> MySQL 数据前端页面</div>
        </div>
        <a class="btn btn-outline-dark" href="index.php">返回首页</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-warning"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="summary" aria-label="数据概览">
        <div class="summary-item">
            <span>注册用户</span>
            <strong><?= count($users) ?></strong>
        </div>
        <div class="summary-item">
            <span>订单需求</span>
            <strong><?= count($orders) ?></strong>
        </div>
        <div class="summary-item">
            <span>数据库状态</span>
            <strong><?= $pdo instanceof PDO && !$error ? '正常' : '异常' ?></strong>
        </div>
    </section>

    <section class="data-panel">
        <div class="panel-head">
            <h2>用户注册表</h2>
            <span class="text-muted">users</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>ID</th><th>姓名</th><th>手机号</th><th>注册时间</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= h((string) $user['id']) ?></td>
                        <td><?= h($user['name']) ?></td>
                        <td><?= h($user['mobile']) ?></td>
                        <td><?= h($user['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                    <tr><td colspan="4" class="text-muted text-center py-4">暂无注册用户</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="data-panel">
        <div class="panel-head">
            <h2>用户订单表</h2>
            <span class="text-muted">orders</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>ID</th><th>下单时间</th><th>客户</th><th>注册用户</th><th>电话</th><th>分类</th><th>预算</th><th>地址</th><th>状态</th><th>需求</th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?= h((string) $order['id']) ?></td>
                        <td><?= h($order['created_at']) ?></td>
                        <td><?= h($order['customer_name']) ?></td>
                        <td><?= h($order['registered_name'] ?: '未绑定') ?></td>
                        <td><?= h($order['mobile']) ?></td>
                        <td><?= h(category_name($categories, $order['category'])) ?></td>
                        <td><?= h($order['budget']) ?></td>
                        <td><?= h($order['address']) ?></td>
                        <td><?= h($order['status']) ?></td>
                        <td class="requirement-cell"><?= h($order['requirements']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                    <tr><td colspan="10" class="text-muted text-center py-4">暂无订单需求</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
