let PO_CONFIG = {
    closeDate: "2026-12-30T23:59:00", 
    waAdmin: "62818895488" 
};

// Data Default (Pengganti CSV/PHP)
let DATABASE_MENU = [
    { id: 1, name: "Nasi Soto", price: 30000, img: "Soto.jpeg", desc: "Ayam suwir vegan berempah khas Nusantara.", stok: 50 },
    { id: 2, name: "Nasi Liwet", price: 30000, img: "Liwet.jpeg", desc: "Nasi gurih santan dengan lauk lengkap.", stok: 20 },
    { id: 3, name: "Onigiri", price: 18000, img: "Onigiri.jpeg", desc: "Isi tuna vegan yang praktis dan mengenyangkan.", stok: 30 },
    { id: 4, name: "Mie Sop", price: 25000, img: "Misop.jpeg", desc: "Mie kuah segar dengan bakso vegan.", stok: 0 }, // Contoh Sold Out
    { id: 5, name: "Nasi Bakar", price: 28000, img: "NasiBakar.jpeg", desc: "Nasi bakar harum dengan isian jamur.", stok: 15 }
];

let cart = JSON.parse(localStorage.getItem('hs_cart')) || [];

window.addEventListener("load", function() {
    // 1. Ambil Data User dari Halaman Login
    const userData = JSON.parse(localStorage.getItem('hs_user_data'));
    if(userData) {
        let navMsg = document.getElementById('navWelcomeMsg');
        if(navMsg) navMsg.innerText = "Halo, " + userData.name.split(" ")[0];
        
        let bName = document.getElementById('buyer-name');
        let bAddress = document.getElementById('buyer-address');
        if(bName) bName.value = userData.name;
        if(bAddress) bAddress.value = userData.address;
    }

    // 2. Render UI
    renderMainMenu(DATABASE_MENU);
    updateCartUI();
    startCountdown();
});

function renderMainMenu(data) {
    const container = document.getElementById('menu-container');
    if(!container) return;
    container.innerHTML = '';
    
    data.forEach(item => {
        let isSoldOut = item.stok <= 0;
        let html = `
            <div class="col-md-4 col-sm-6" data-aos="zoom-in">
                <div class="card h-100 border-0 shadow-sm position-relative card-menu">
                    <span class="badge ${isSoldOut ? 'bg-danger' : 'bg-success'} position-absolute" style="top:10px; right:10px;">
                        ${isSoldOut ? 'HABIS' : 'Tersedia: ' + item.stok}
                    </span>
                    <img src="${item.img}" class="card-img-top p-3" onerror="this.src='https://placehold.co/300x200?text=Food'" style="height:220px; object-fit:cover; border-radius: 15px;">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title fw-bold text-dark">${item.name}</h5>
                        <p class="card-text text-muted small flex-grow-1">${item.desc}</p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <h6 class="text-primary fw-bold mb-0">Rp ${item.price.toLocaleString('id-ID')}</h6>
                            <button class="btn btn-outline-primary btn-sm px-3" onclick="addToCart(${item.id})" ${isSoldOut ? 'disabled' : ''}>
                                ${isSoldOut ? 'Sold Out' : '+ Tambah'}
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;
        container.innerHTML += html;
    });
}

function addToCart(id) {
    let product = DATABASE_MENU.find(p => p.id === id); 
    if (!product) return;
    
    let itemInCart = cart.find(i => i.id === id);
    if (itemInCart) {
        if(itemInCart.qty >= product.stok) return showToast("Stok tidak mencukupi!");
        itemInCart.qty += 1; 
    } else {
        cart.push({ id: product.id, name: product.name, price: product.price, qty: 1 });
    }
    
    localStorage.setItem('hs_cart', JSON.stringify(cart));
    updateCartUI();
    showToast(`✅ ${product.name} ditambahkan!`);
}

function updateCartUI() {
    let listContainer = document.getElementById('cartList'); 
    let subtotal = 0;
    
    if(!listContainer) return;

    if(cart.length === 0) { 
        listContainer.innerHTML = '<p class="text-center text-muted m-0">Belum ada pesanan.</p>'; 
    } else {
        listContainer.innerHTML = '';
        cart.forEach((item, index) => {
            let itemTotal = item.price * item.qty; subtotal += itemTotal;
            listContainer.innerHTML += `
                <div class="d-flex justify-content-between border-bottom py-2">
                  <div><strong>${item.name}</strong><br><small>${item.qty} x Rp ${item.price.toLocaleString('id-ID')}</small></div>
                  <div class="d-flex align-items-center gap-3">
                    <strong>Rp ${itemTotal.toLocaleString('id-ID')}</strong>
                    <button class="btn btn-sm btn-danger py-0 px-2" onclick="hapusItem(${index})">x</button>
                  </div>
                </div>`;
        });
    }
    
    let countEl = document.getElementById('cart-count');
    if(countEl) countEl.innerText = cart.reduce((acc, i) => acc + i.qty, 0);
    
    let totalEl = document.getElementById('cartTotal');
    if(totalEl) totalEl.innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
}

function hapusItem(index) { 
    cart.splice(index, 1); 
    localStorage.setItem('hs_cart', JSON.stringify(cart)); 
    updateCartUI(); 
}

function checkoutWA() {
    if(cart.length === 0) return alert("Keranjang pesanan masih kosong!");
    
    const user = JSON.parse(localStorage.getItem('hs_user_data'));
    let subtotal = cart.reduce((sum, i) => sum + (i.price * i.qty), 0);
    let shippingSelect = document.getElementById('shipping-zone');
    let shippingMethod = shippingSelect ? shippingSelect.options[shippingSelect.selectedIndex].text : "Ambil Sendiri";
    
    let msg = `Halo Admin Healthy Secret!%0A%0A*DETAIL PEMESAN:*%0A👤 Nama: ${user.name}%0A📍 Alamat: ${user.address}%0A🚚 Pengiriman: ${shippingMethod}%0A%0A*PESANAN:*%0A`;
    cart.forEach(item => { msg += `- ${item.name} (${item.qty}x) = Rp ${(item.price * item.qty).toLocaleString('id-ID')}%0A`; });
    
    msg += `%0A*GRAND TOTAL:* Rp ${subtotal.toLocaleString('id-ID')}%0A%0AMohon konfirmasi rekeningnya. Terima kasih!`;
    
    window.open(`https://wa.me/${PO_CONFIG.waAdmin}?text=${msg}`);
    cart = []; localStorage.removeItem('hs_cart'); updateCartUI();
}

function showPopup(desc) { document.getElementById('popupContent').innerText = desc; document.getElementById('popup').style.display = 'block'; }
function closePopup() { document.getElementById('popup').style.display = 'none'; }
function showToast(msg) { 
    const c = document.getElementById('toast-container'); 
    const el = document.createElement('div'); 
    el.className = 'bg-dark text-white p-2 rounded shadow-sm mb-2'; 
    el.innerText = msg; 
    c.appendChild(el); 
    setTimeout(() => el.remove(), 3000); 
}

function startCountdown() {
  const deadline = new Date(PO_CONFIG.closeDate).getTime();
  setInterval(() => {
    const diff = deadline - new Date().getTime();
    if (diff > 0) {
        let d = document.getElementById('days'), h = document.getElementById('hours'), m = document.getElementById('minutes'), s = document.getElementById('seconds');
        if(d) d.innerText = Math.floor(diff / (864e5));
        if(h) h.innerText = Math.floor((diff % 864e5) / 36e5).toString().padStart(2,'0');
        if(m) m.innerText = Math.floor((diff % 36e5) / 6e4).toString().padStart(2,'0');
        if(s) s.innerText = Math.floor((diff % 6e4) / 1e3).toString().padStart(2,'0');
    }
  }, 1000);
}