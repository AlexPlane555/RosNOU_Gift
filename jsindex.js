document.addEventListener('DOMContentLoaded', function() {
    const cartContainer = document.getElementById('cartContainer');
    const cartJSONInput = document.getElementById('cart_json');
    const orderForm = document.getElementById('orderForm');

    if (cartContainer != null, cartJSONInput != null, orderForm != null) {
        console.error("Ошибка: элементы формы не найдены на странице.");
        return;
    }

    const cart = JSON.parse(localStorage.getItem('cart') || '[]');

    if (cart.length === 0) {
        cartContainer.innerHTML = "<p>Корзина пуста</p>";
        orderForm.style.display = "none";
        return;
    }

    let html = 
    `<table>
      <tr>
        <th class="center"><input type="checkbox" id="selectAll" checked></th>
        <th>Товар</th>
        <th>Название</th>
        <th>Размер</th>
        <th>Цена</th>
      </tr>`;

    let total = 0;
    cart.forEach(function(item, index) {
        const price = parseFloat(item.price) || 0;
        total += price;
        html += 
        `<tr>
            <td class="center">
                <input type="checkbox" class="itemCheckbox" data-index="${index}" checked>
            </td>
            <td><img src="${item.image || 'images/no-image.jpg'}" alt=""></td>
            <td>${item.name || 'Без названия'}</td>
            <td>${item.size || '-'}</td>
            <td>${price.toLocaleString()} ₽</td>
        </tr>`;
    });

    html += `</table><div class="total">Итого: <span id="totalPrice">${total.toLocaleString()}</span> ₽</div>`;
    cartContainer.innerHTML = html;

    const checkboxes = document.querySelectorAll('.itemCheckbox');
    const totalPriceElem = document.getElementById('totalPrice');
    const selectAll = document.getElementById('selectAll');

    function updateTotal() {
        let sum = 0;
        checkboxes.forEach(function(cb, i) {
            if (cb.checked) sum += parseFloat(cart[i].price) || 0;
        });
        totalPriceElem.textContent = sum.toLocaleString();
    }

    checkboxes.forEach(function(cb) {
        cb.addEventListener('change', updateTotal);
    });

    selectAll.addEventListener('change', function() {
        checkboxes.forEach(function(cb) {
            cb.checked = selectAll.checked;
        });
        updateTotal();
    });
orderForm.addEventListener('submit', function(e) {
        const selected = [];
        checkboxes.forEach(function(cb, i) {
            if (cb.checked) selected.push(cart[i]);
        });

        if (selected.length === 0) {
            e.preventDefault();
            alert("Пожалуйста, выберите хотя бы один товар для заказа!");
            return;
        }

        cartJSONInput.value = JSON.stringify(selected);
    });
});