(function () {
    var storageKey = 'qianse_cart';
    var cartItems = document.getElementById('cartItems');
    var emptyCart = document.getElementById('emptyCart');
    var selectedInput = document.getElementById('selectedItems');
    var selectAll = document.getElementById('selectAllCart');
    var clearCart = document.getElementById('clearCart');
    var form = document.getElementById('cartOrderForm');

    function readCart() {
        try {
            return JSON.parse(localStorage.getItem(storageKey) || '[]');
        } catch (error) {
            return [];
        }
    }

    function writeCart(items) {
        localStorage.setItem(storageKey, JSON.stringify(items));
        updateCount();
    }

    function updateCount() {
        var count = readCart().length;
        document.querySelectorAll('.cart-count').forEach(function (badge) {
            badge.textContent = String(count);
        });
    }

    function renderCart() {
        var items = readCart();
        cartItems.innerHTML = '';
        emptyCart.hidden = items.length > 0;

        items.forEach(function (item, index) {
            var row = document.createElement('label');
            row.className = 'cart-row';
            row.innerHTML = [
                '<input type="checkbox" class="cart-check" checked data-index="' + index + '">',
                '<img src="' + item.image + '" alt="">',
                '<span><strong>' + item.name + '</strong><em>' + item.categoryName + ' · ' + item.price + '</em></span>',
                '<button class="cart-remove" type="button" data-index="' + index + '">删除</button>'
            ].join('');
            cartItems.appendChild(row);
        });

        updateSelectedItems();
        updateCount();
    }

    function updateSelectedItems() {
        var items = readCart();
        var selected = [];
        document.querySelectorAll('.cart-check:checked').forEach(function (checkbox) {
            var item = items[Number(checkbox.dataset.index)];
            if (item) {
                selected.push(item.categoryName + ' - ' + item.name + ' - ' + item.price);
            }
        });
        selectedInput.value = selected.join("\n");
    }

    cartItems.addEventListener('change', function (event) {
        if (event.target.classList.contains('cart-check')) {
            updateSelectedItems();
        }
    });

    cartItems.addEventListener('click', function (event) {
        if (!event.target.classList.contains('cart-remove')) {
            return;
        }
        var items = readCart();
        items.splice(Number(event.target.dataset.index), 1);
        writeCart(items);
        renderCart();
    });

    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.cart-check').forEach(function (checkbox) {
            checkbox.checked = selectAll.checked;
        });
        updateSelectedItems();
    });

    clearCart.addEventListener('click', function () {
        writeCart([]);
        renderCart();
    });

    form.addEventListener('submit', function (event) {
        updateSelectedItems();
        if (!selectedInput.value) {
            event.preventDefault();
            alert('请至少勾选一个购物车商品。');
            return;
        }
        if (form.dataset.preview === 'true') {
            event.preventDefault();
            alert('这是静态预览页。正式部署后，cart.php 会把选中商品和客户需求保存到数据库。');
        }
    });

    renderCart();
})();
