function getCart() {
  try {
    return JSON.parse(localStorage.getItem("cart")) || [];
  } catch {
    return [];
  }
}

function saveCart(cart) {
  localStorage.setItem("cart", JSON.stringify(cart));
  updateCartCounter(); 
}

function updateCartCounter() {
  const cart = getCart();
  const totalCount = cart.length;
  
  let cartCountElem = document.querySelector('.cart-count');

  if (!cartCountElem) {
    const cartIcon = document.querySelector('.cart-icon');
    if (cartIcon) {
      cartCountElem = document.createElement('span');
      cartCountElem.className = 'cart-count';
      cartIcon.style.position = 'relative';
      cartIcon.appendChild(cartCountElem);
    }
  }

  if (cartCountElem) {
    if (totalCount > 0) {
      cartCountElem.textContent = totalCount;
      cartCountElem.style.display = 'flex';
    } else {
      cartCountElem.style.display = 'none';
    }
  }
}

function addToCart(product) {
  let cart = getCart();
  cart.push({
    ...product,
    quantity: 1
  });
  saveCart(cart);
  showCartPopup(); 
}

function removeFromCart(index) {
  let cart = getCart();
  cart.splice(index, 1);
  saveCart(cart);
  showCartPopup(); 
}

function updateQuantity(index, newQuantity) {
  if (newQuantity < 1) {
    removeFromCart(index);
    return;
  }
  
  let cart = getCart();
  cart[index].quantity = newQuantity;
  saveCart(cart);
  showCartPopup();
}

function getItemKey(item) {
  return String(item.id) + '__' + String(item.size || '');
}

function groupCart(cart) {
  const groups = new Map();
  cart.forEach((item, index) => {
    const key = getItemKey(item);
    if (!groups.has(key)) {
      groups.set(key, { item: item, indexes: [] });
    }
    groups.get(key).indexes.push(index);
  });
  return Array.from(groups.values());
}

function increaseQuantity(id, size) {
  let cart = getCart();
  const existing = cart.find(item =>
    String(item.id) === String(id) && String(item.size || '') === String(size || '')
  );
  if (existing) {
    cart.push({ ...existing, quantity: 1 });
    saveCart(cart);
    showCartPopup();
  }
}

function decreaseQuantity(id, size) {
  let cart = getCart();
  const idx = cart.findIndex(item =>
    String(item.id) === String(id) && String(item.size || '') === String(size || '')
  );
  if (idx !== -1) {
    cart.splice(idx, 1);
    saveCart(cart);
    showCartPopup();
  }
}

function removeAllFromCart(id, size) {
  let cart = getCart().filter(item =>
    !(String(item.id) === String(id) && String(item.size || '') === String(size || ''))
  );
  saveCart(cart);
  showCartPopup();
}

async function getActualPrices(productIds) {
  try {
    const response = await fetch('get_prices.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ ids: productIds })
    });
    
    if (!response.ok) {
      throw new Error('Ошибка загрузки цен');
    }
    
    return await response.json();
  } catch (error) {
    console.error('Ошибка при получении цен:', error);
    return null;
  }
}

async function Placeanorder() {
  const cart = getCart();
  if (cart.length === 0) {
    alert("Корзина пуста!");
    return;
  }

  const productIds = cart.map(item => item.id);
  const actualPrices = await getActualPrices(productIds);
  
  if (actualPrices) {
    const updatedCart = cart.map(item => {
      const actualPrice = actualPrices[item.id];
      if (actualPrice !== undefined) {
        return { ...item, price: actualPrice };
      }
      return item;
    });
    saveCart(updatedCart);
  }

  const ids = cart.map(i => i.id).join(',');
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = 'PlaceOrder.php';

  const input = document.createElement('input');
  input.type = 'hidden';
  input.name = 'ids';
  input.value = ids;
  form.appendChild(input);

  document.body.appendChild(form);
  form.submit();
}

async function renderCart() {
  const cart = getCart();
  const popup = document.getElementById('cartPopup');
  if (!popup) return;

  let actualPrices = null;
  if (cart.length > 0) {
    const productIds = [...new Set(cart.map(item => item.id))];
    actualPrices = await getActualPrices(productIds);
  }

  if (cart.length === 0) {
    popup.innerHTML = 
      `<div class="cart-overlay">
        <div class="cart-box">
          <div class="cart-header">
            <span>Корзина</span>
            <button class="close-btn" onclick="closeCart()">×</button>
          </div>
          <div class="cart-content empty">
            <p>Корзина пуста</p>
          </div>
        </div>
      </div>`
    ;
    return;
  }

  const groups = groupCart(cart);

  const total = cart.reduce((sum, item) => {
    const actualPrice = actualPrices ? actualPrices[item.id] : null;
    const price = actualPrice !== undefined ? parseFloat(actualPrice) : parseFloat(item.price || 0);
    const quantity = item.quantity || 1;
    return sum + (price * quantity);
  }, 0);

  popup.innerHTML = 
    `<div class="cart-overlay">
      <div class="cart-box">
        <div class="cart-header">
          <span>Корзина</span>
          <button class="close-btn" onclick="closeCart()">×</button>
        </div>

        <div class="cart-content">
          ${groups.map(group => {
            const item = group.item;
            const qty = group.indexes.length; 
            const firstImg = item.image ? item.image.split(';')[0] : 'images/no-image.jpg';
            const actualPrice = actualPrices ? actualPrices[item.id] : null;
            const displayPrice = actualPrice !== undefined ? actualPrice : item.price;
            const itemTotal = displayPrice * qty;
            
            const idJson = JSON.stringify(item.id);
            const sizeJson = JSON.stringify(item.size || '');
            
            return `<div class="cart-item">
              <img src="${firstImg}" alt="">
              <div class="cart-info">
                <div class="cart-name">${escapeHtml(item.name)}</div>
                <div class="cart-size">${item.size || '-'}</div>
                <div class="cart-price">${displayPrice} ₽ × ${qty} = ${itemTotal.toLocaleString()} ₽</div>
              </div>
              <div class="cart-qty-controls">
                <button class="qty-btn" onclick='decreaseQuantity(${idJson}, ${sizeJson})'>−</button>
                <span class="qty-value">${qty}</span>
                <button class="qty-btn" onclick='increaseQuantity(${idJson}, ${sizeJson})'>+</button>
              </div>
              <button class="remove-btn" onclick='removeAllFromCart(${idJson}, ${sizeJson})'>×</button>
            </div>`;
          }).join('')}
        </div>

        <div class="cart-footer">
          <div class="cart-total">Итого: <strong>${total.toLocaleString()} ₽</strong></div>
          ${actualPrices ? '<div class="price-notice">Цены актуальны</div>' : ''}
          <button class="checkout-btn" onclick="Placeanorder()">Оформить заказ</button>
        </div>
      </div>
    </div>`
  ;
}

function escapeHtml(text) {
  if (!text) return '';
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

async function showCartPopup() {
  const popup = document.getElementById('cartPopup');
  if (!popup) return;

  await renderCart();

  popup.classList.remove('hidden');
  popup.classList.add('visible');
  
  const overlay = popup.querySelector('.cart-overlay');
  if (overlay) {
    overlay.classList.remove('hidden');
    overlay.classList.add('visible');
  }
}

function closeCart() {
  const popup = document.getElementById('cartPopup');
  if (!popup) return;
  popup.classList.add('hidden');
  popup.classList.remove('visible');
  
  const overlay = popup.querySelector('.cart-overlay');
  if (overlay) {
    overlay.classList.add('hidden');
    overlay.classList.remove('visible');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  updateCartCounter();
  
  const popup = document.getElementById('cartPopup');
  if (popup) {
    popup.classList.add('hidden');
  }
});