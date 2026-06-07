(function () {
    var storageKey = 'qianse_cart';

    function readCart() {
        try {
            return JSON.parse(localStorage.getItem(storageKey) || '[]');
        } catch (error) {
            return [];
        }
    }

    function writeCart(items) {
        localStorage.setItem(storageKey, JSON.stringify(items));
        updateCartCount();
    }

    function updateCartCount() {
        var count = readCart().length;
        document.querySelectorAll('.cart-count').forEach(function (badge) {
            badge.textContent = String(count);
        });
    }

    function productId(product) {
        return [product.category, product.name, product.price].join('|');
    }

    function addProduct(product) {
        var items = readCart();
        var id = productId(product);
        var exists = items.some(function (item) {
            return productId(item) === id;
        });
        if (!exists) {
            items.push(product);
            writeCart(items);
        }
        return !exists;
    }

    function applyProductFilter(filter) {
        document.querySelectorAll('.category-tabs button[data-filter]').forEach(function (item) {
            item.classList.toggle('active', item.dataset.filter === filter);
        });
        document.querySelectorAll('.product-item').forEach(function (card) {
            card.hidden = filter !== 'all' && card.dataset.category !== filter;
        });
    }

    document.querySelectorAll('.category-tabs button[data-filter]').forEach(function (button) {
        button.addEventListener('click', function () {
            applyProductFilter(button.dataset.filter);
        });
    });

    document.querySelectorAll('.add-cart').forEach(function (button) {
        button.addEventListener('click', function () {
            var added = addProduct({
                name: button.dataset.name,
                category: button.dataset.category,
                categoryName: button.dataset.categoryName,
                price: button.dataset.price,
                image: button.dataset.image
            });
            button.textContent = added ? '已加入' : '已在购物车';
            button.classList.add('added');
            window.setTimeout(function () {
                button.textContent = '加入购物车';
                button.classList.remove('added');
            }, 1200);
        });
    });

    var activeButton = document.querySelector('.category-tabs button.active[data-filter]');
    if (activeButton) {
        applyProductFilter(activeButton.dataset.filter);
    }
    updateCartCount();
})();
