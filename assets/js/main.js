// FloraPick - Main JavaScript

// ---- Cart (sessionStorage) ----
const Cart = {
    get() {
        return JSON.parse(sessionStorage.getItem('fp_cart') || '[]');
    },
    save(items) {
        sessionStorage.setItem('fp_cart', JSON.stringify(items));
        Cart.updateBadge();
    },
    add(id, name, price, image, qty = 1, customization = '') {
        const items = Cart.get();
        const existing = items.find(i => i.id == id && i.customization === customization);
        if (existing) {
            existing.qty += qty;
        } else {
            items.push({ id, name, price: parseFloat(price), image, qty, customization });
        }
        Cart.save(items);
        showToast(`${name} added to cart! 🌸`);
    },
    remove(index) {
        const items = Cart.get();
        items.splice(index, 1);
        Cart.save(items);
    },
    updateQty(index, qty) {
        const items = Cart.get();
        if (qty < 1) { Cart.remove(index); return; }
        items[index].qty = qty;
        Cart.save(items);
    },
    clear() {
        sessionStorage.removeItem('fp_cart');
        Cart.updateBadge();
    },
    total() {
        return Cart.get().reduce((sum, i) => sum + i.price * i.qty, 0);
    },
    count() {
        return Cart.get().reduce((sum, i) => sum + i.qty, 0);
    },
    updateBadge() {
        const badge = document.getElementById('cart-count');
        if (badge) {
            const c = Cart.count();
            badge.textContent = c;
            badge.style.display = c > 0 ? 'inline-flex' : 'none';
        }
    }
};

// ---- Toast notification ----
function showToast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    const bg = type === 'success' ? '#eaf3de' : '#fcebeb';
    const color = type === 'success' ? '#3b6d11' : '#a32d2d';
    toast.style.cssText = `background:${bg};color:${color};padding:12px 20px;border-radius:10px;font-size:14px;font-weight:500;box-shadow:0 4px 16px rgba(0,0,0,.12);animation:slideIn .2s ease;max-width:280px;`;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity .3s'; setTimeout(() => toast.remove(), 300); }, 3000);
}

const style = document.createElement('style');
style.textContent = `@keyframes slideIn { from { transform: translateY(10px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }`;
document.head.appendChild(style);

// ---- Confirm delete ----
function confirmDelete(message = 'Are you sure you want to delete this?') {
    return confirm(message);
}

// ---- Search filter (table rows) ----
function initTableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('input', () => {
        const q = input.value.toLowerCase();
        document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// ---- Init cart badge on page load ----
document.addEventListener('DOMContentLoaded', () => {
    Cart.updateBadge();
    // Init any table search inputs
    initTableSearch('search-input', 'data-table');
});
