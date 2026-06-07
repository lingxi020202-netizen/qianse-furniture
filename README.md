# 千色家私官网

这是一个适合阿里云轻量应用服务器单机 LNMP 部署的小企业家具网站，主营定制沙发，同时展示床和床垫、餐桌餐椅、电视柜、衣柜等常用家具。

门店地址：广东省惠州市龙门县龙城街道西林路千色家私

## 功能

- 首页顶部搜索栏
- 首页沙发轮播图
- 主营业务分类筛选
- 定制沙发重点板块
- 门店环境与地址展示
- 首页顶部弹窗注册，客户可以先预览再注册
- 每个商品都有“加入购物车”
- 独立购物车页面，支持多选商品后提交需求
- 购物车需求提交并保存到 MySQL
- 后台查看订单、添加产品图片路径和价格

## 推荐架构

你的服务器是 2 核 2G 内存、40G 系统盘，建议使用 LNMP 单机部署：

- Rocky Linux 9.5 Minimal
- Nginx 1.30.x stable
- PHP 8.4.x + PHP-FPM
- MySQL 8.4 LTS

这个网站不需要 Node 常驻服务，PHP + MySQL 就够用，资源占用低，后期也方便维护。

## 文件说明

- `index.php`：前台首页、搜索、弹窗注册、加入购物车
- `cart.php`：购物车页面，多选商品并提交需求
- `admin.php`：后台管理，查看订单、添加产品
- `data.php`：站点基础信息、默认分类和默认产品
- `config.php`：数据库和后台密码配置
- `db.php`：数据库连接
- `database.sql`：MySQL 建表脚本
- `preview.html`：静态首页预览
- `cart-preview.html`：静态购物车预览
- `assets/css/style.css`：页面样式
- `assets/js/cart.js`：首页产品筛选和加入购物车
- `assets/js/cart-page.js`：购物车多选、删除、提交
- `assets/images/`：放轮播图、沙发图、门店环境图、产品图

## 图片替换

先把图片上传到：

```bash
/www/wwwroot/qianse-furniture/assets/images/
```

然后在后台添加产品时填写类似路径：

```text
assets/images/sofa-01.jpg
```

首页轮播和默认分类图可以在 `data.php` 里修改 `image` 字段。

## MySQL 初始化

登录 MySQL 后执行：

```bash
mysql -uroot -p < database.sql
```

创建网站账号：

```sql
CREATE USER 'qianse_user'@'localhost' IDENTIFIED BY '请换成强密码';
GRANT ALL PRIVILEGES ON qianse_furniture.* TO 'qianse_user'@'localhost';
FLUSH PRIVILEGES;
```

然后修改 `config.php`：

```php
'username' => 'qianse_user',
'password' => '请换成强密码',
```

后台密码也要修改：

```php
'password' => '请换成后台强密码',
```

## Nginx 站点配置

站点目录建议：

```bash
/www/wwwroot/qianse-furniture
```

Nginx 配置示例：

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /www/wwwroot/qianse-furniture;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php-fpm/www.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~* \.(jpg|jpeg|png|gif|webp|css|js|ico)$ {
        expires 30d;
        access_log off;
    }
}
```

检查并重载：

```bash
sudo nginx -t
sudo systemctl reload nginx
```

## 权限

```bash
sudo chown -R nginx:nginx /www/wwwroot/qianse-furniture
sudo find /www/wwwroot/qianse-furniture -type d -exec chmod 755 {} \;
sudo find /www/wwwroot/qianse-furniture -type f -exec chmod 644 {} \;
```

## 访问

- 前台：`http://你的域名/`
- 购物车：`http://你的域名/cart.php`
- 后台：`http://你的域名/admin.php`

部署前请先把 `config.php` 里的数据库密码和后台密码换掉。
