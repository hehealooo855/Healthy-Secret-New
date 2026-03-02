<?php
session_start();

// FITUR KEAMANAN: Authorization Check (Cegah akses langsung via URL)
// Jika pengguna belum verifikasi OTP, tendang kembali ke halaman index
if (!isset($_SESSION['is_verified']) || $_SESSION['is_verified'] !== true) {
    header("Location: index.php");
    exit();
}

// Ekstrak data user dari server (aman dari manipulasi LocalStorage) untuk dilempar ke UI
$user_name = $_SESSION['user_data']['name'] ?? '';
$user_address = $_SESSION['user_data']['address'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <title>Healthy Secret - Premium PO System</title>
  <meta name="description" content="Open PO Makanan Vegan Sehat & Higienis. Pesan sekarang sebelum ditutup!">
  <meta property="og:title" content="Healthy Secret - Premium Vegan PO">
  <meta property="og:description" content="Nikmati menu sehat mingguan. Klik untuk pesan!">
  <meta property="og:image" content="https://placehold.co/600x400/0a74da/fff?text=Healthy+Secret"> 
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Playfair+Display:wght@700&family=Poppins:wght@500;700&display=swap" rel="stylesheet">

  <style>
    /* GLOBAL STYLE */
    :root {
      --primary: #0a74da;   
      --accent: #d4af37;    
      --accent-light: #ffda79; 
      --dark: #333;
      --light-bg: #f9fbfd;
      --disabled-gray: #b0b0b0;
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif; 
      background-color: var(--light-bg); 
      color: var(--dark);
      overflow-x: hidden;
    }
    
    html { scroll-behavior: smooth; }

    /* TOAST NOTIFICATION (PENGGANTI ALERT) */
    #toast-container {
        position: fixed;
        bottom: 30px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 10000;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .toast-msg {
        background: rgba(0,0,0,0.8);
        color: white;
        padding: 12px 25px;
        border-radius: 50px;
        font-size: 14px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        animation: fadeInOut 3s forwards;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    @keyframes fadeInOut {
        0% { opacity: 0; transform: translateY(20px); }
        15% { opacity: 1; transform: translateY(0); }
        85% { opacity: 1; transform: translateY(0); }
        100% { opacity: 0; transform: translateY(-20px); }
    }

    /* PO BANNER & TIMER */
    .po-banner {
      background-color: #212529;
      color: #fff;
      text-align: center;
      padding: 12px 0;
      font-size: 13px;
      position: relative;
      z-index: 1031;
      display: flex;
      justify-content: center;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }
    
    .timer-box {
      background: rgba(255,255,255,0.15);
      padding: 3px 8px;
      border-radius: 4px;
      color: var(--accent-light);
      font-weight: bold;
      font-family: monospace;
      font-size: 14px;
    }

    /* NAVBAR */
    .navbar { transition: all 0.3s ease; padding: 15px 0; top: 0; }
    .navbar.scrolled { background: rgba(255, 255, 255, 0.95); box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 10px 0; }
    .nav-link { color: #333 !important; font-weight: 600; transition: all 0.3s ease; position: relative; }
    .nav-link:hover { color: var(--primary) !important; }
    .nav-link::after { content: ''; position: absolute; width: 0; height: 2px; bottom: 0; left: 0; background-color: var(--accent); transition: width 0.3s ease; }
    .nav-link:hover::after { width: 100%; }

    /* HERO SECTION */
    .hero-slider { position: relative !important; height: 70vh; width: 100%; overflow: hidden; display: block; }
    .slides { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
    .slide-img { width: 100%; height: 100%; object-fit: cover; position: absolute; opacity: 0; transition: opacity 1s ease; }
    
    .hero-text { 
      position: absolute !important; top: 50% !important; left: 50% !important; 
      transform: translate(-50%, -50%) !important; z-index: 100; width: 90%; max-width: 800px; 
      text-align: center; background: rgba(0, 0, 0, 0.55); backdrop-filter: blur(4px); 
      padding: 40px; border-radius: 20px; color: white; box-shadow: 0 20px 50px rgba(0,0,0,0.3); 
      transition: transform 0.3s ease; 
    }
    .hero-text:hover { transform: translate(-50%, -52%) !important; border: 1px solid rgba(255, 218, 121, 0.3); }
    .hero-text h1 { font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--accent-light); margin-bottom: 15px; }
    
    .btn-hero { 
      background: var(--accent-light); color: #333; border: none; border-radius: 50px; 
      font-weight: bold; padding: 12px 35px; transition: all 0.3s ease; text-decoration: none; 
      display: inline-block; margin-top: 15px; 
    }
    .btn-hero:hover { background: #fff; color: var(--primary); transform: translateY(-3px); }

    /* FEATURES & TESTIMONIALS */
    .features { position: relative; z-index: 20; margin-top: -60px; padding-bottom: 50px; }
    .feature-container { display: flex; flex-wrap: wrap; justify-content: center; gap: 30px; padding: 0 20px; }
    .feature-box { flex: 1; min-width: 280px; background: #ffffff; padding: 40px 30px; border-radius: 20px; text-align: center; box-shadow: 0 15px 40px rgba(0,0,0,0.08); border-bottom: 4px solid transparent; transition: all 0.3s ease; }
    .feature-box:hover { transform: translateY(-10px); border-bottom: 4px solid var(--accent); }
    .icon { font-size: 40px; background: #fdfbf7; width: 90px; height: 90px; line-height: 90px; border-radius: 50%; margin: 0 auto 20px auto; box-shadow: inset 0 0 20px rgba(212, 175, 55, 0.1); transition: 0.3s; }
    .feature-box:hover .icon { transform: scale(1.1); background: #fff9e6; }
    
    .testimonials { padding: 50px 20px; text-align: center; background: #f8faff; }
    .testi-card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: 0.3s; }
    .testi-card:hover { transform: scale(1.02); }

    /* MENU & CARD */
    .gallery, .menu-section { padding: 60px 20px; text-align: center; background: #f9fbfd; }
    
    #menuScroll { display: flex; gap: 18px; overflow-x: auto; scroll-behavior: smooth; padding: 20px 10px; width: 85%; margin: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; border-radius: 10px; }
    #menuScroll::-webkit-scrollbar { display: none; }
    
    .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto; }
    
    .slide, .menu-card { background: #fff; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 20px rgba(0,0,0,0.05); transition: all 0.4s ease; border: 1px solid transparent; position: relative; }
    .slide { display: inline-block; width: 260px; flex-shrink: 0; padding: 15px; text-align: center; vertical-align: top; }
    .menu-card { display: flex; flex-direction: column; scroll-margin-top: 100px; }
    
    .menu-card:not(.closed):hover, .slide:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); border-color: var(--accent-light); }
    
    .menu-card.closed { filter: grayscale(100%); opacity: 0.7; }
    .menu-card.closed .btn-pesan, 
    .menu-card.closed .qty-input { background-color: var(--disabled-gray); cursor: not-allowed; pointer-events: none; border-color:#ccc; }
    .menu-card.closed img { opacity: 0.6; }

    .status-badge { position: absolute; top: 15px; left: 15px; padding: 5px 12px; border-radius: 50px; color: white; font-size: 11px; font-weight: bold; z-index: 5; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
    .badge-open { background: var(--primary); }
    .badge-closed { background: #555; }

    .slide img { width: 100%; height: 160px; object-fit: cover; border-radius: 10px; transition: 0.5s; } 
    .menu-card img { width: 100%; height: 200px; object-fit: cover; transition: 0.5s; }
    .menu-card:hover img { transform: scale(1.05); }

    .card-body { padding: 20px; }
    .price { color: var(--accent); font-weight: bold; font-size: 1.1rem; margin-bottom: 15px; display: block; }
    
    .action-row { display: flex; align-items: center; gap: 10px; margin-top: 10px; }
    .qty-input { width: 60px; padding: 8px; text-align: center; border: 1px solid #ddd; border-radius: 8px; font-weight: bold; color: var(--primary); }
    
    .btn-overview { width: 100%; background: #eef2ff; color: var(--primary); border: none; padding: 10px; border-radius: 8px; font-weight: 600; margin-bottom: 10px; transition: 0.3s; }
    .btn-overview:hover { background: var(--primary); color: white; }
    .btn-pesan { flex: 1; background: var(--primary); color: white; border: none; padding: 10px; border-radius: 8px; font-weight: 600; transition: 0.3s; }
    .btn-pesan:hover { background: var(--accent); transform: translateY(-2px); }
    .card-btn { background: var(--primary); color: white; border: none; padding: 10px; border-radius: 8px; width: 100%; }

    /* FOOTER & EXTRAS */
    footer { text-align: center; padding: 30px; background: #333; color: white; margin-top: 0; }
    .wa-btn { position: fixed; bottom: 30px; right: 30px; background: #25d366; color: #fff; padding: 15px 25px; border-radius: 50px; text-decoration: none; font-weight: bold; box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4); z-index: 1000; display: flex; align-items: center; gap: 10px; animation: pulse 2s infinite; }
    @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7); } 70% { box-shadow: 0 0 0 15px rgba(37, 211, 102, 0); } 100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); } }

    /* POPUP & CART MODAL */
    #popup, .cart-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); z-index: 9999; }
    .popup-content, .cart-box { background: #fff; margin: 0; width: 90%; max-width: 450px; border-radius: 12px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); animation: slideDown 0.4s ease-out; overflow: hidden; display:flex; flex-direction:column; max-height: 85vh; }
    
    .popup-header, .cart-header { background: var(--primary); padding: 15px; color: white; display: flex; justify-content: space-between; flex-shrink: 0; }
    .popup-body, .cart-body { padding: 20px; overflow-y: auto; flex-grow: 1; }
    .popup-footer, .cart-footer { padding: 20px; text-align: center; border-top: 1px solid #eee; background: #fff; flex-shrink: 0; }
    
    .close-btn { background: none; border: none; color: white; font-size: 24px; cursor: pointer; }
    .checkout-btn { width: 100%; background: #25d366; color: white; padding: 12px; border: none; border-radius: 8px; font-weight: bold; transition:0.3s; }
    .checkout-btn:hover { background: #20bd5a; }
    .btn-close-modal { background: #0a74da; color: white; border: none; padding: 10px; width: 100%; border-radius: 8px; font-weight: bold; transition: 0.3s; }
    .btn-close-modal:hover { background: #085ba8; }
    
    /* INPUT STYLE DI CART */
    .buyer-form input, .buyer-form textarea { width: 100%; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 8px; padding: 10px; font-family: 'Poppins'; font-size: 14px; }
    .buyer-form label { font-size: 12px; font-weight: 600; color: #666; display: block; margin-bottom: 5px; text-align: left; }

    @keyframes slideDown { from { transform: translate(-50%, -60%); opacity: 0; } to { transform: translate(-50%, -50%); opacity: 1; } }
    
    /* Preloader */
    #preloader { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: var(--primary); z-index: 9999; display: flex; justify-content: center; align-items: center; transition: opacity 0.5s ease; }
    .loader { border: 5px solid rgba(255,255,255,0.1); border-top: 5px solid var(--accent-light); border-radius: 50%; width: 60px; height: 60px; animation: spin 1s linear infinite; }
    @keyframes spin { 100% { transform: rotate(360deg); } }
    .floating-shape { position: fixed; border-radius: 50%; filter: blur(80px); z-index: -1; opacity: 0.4; animation: float 10s infinite alternate; }
    .shape-1 { top: -10%; left: -10%; width: 500px; height: 500px; background: rgba(212, 175, 55, 0.15); }
    .shape-2 { bottom: 10%; right: -5%; width: 400px; height: 400px; background: rgba(15, 23, 42, 0.1); }
    @keyframes float { 0% { transform: translateY(0); } 100% { transform: translateY(30px); } }
    @media (max-width: 768px) { .features { margin-top: 30px; } }
  </style>
</head>

<body>

  <div id="preloader"><div class="loader"></div></div>
  <div class="floating-shape shape-1"></div>
  <div class="floating-shape shape-2"></div>
  
  <div id="toast-container"></div>

  <div class="po-banner">
    <div id="banner-text">📢 <b>PRE-ORDER BATCH OPEN</b> | Close Order:</div>
    <div id="countdown" class="d-flex align-items-center gap-1 mx-2">
        <span class="timer-box" id="days">0</span>d :
        <span class="timer-box" id="hours">00</span>h :
        <span class="timer-box" id="minutes">00</span>m :
        <span class="timer-box" id="seconds">00</span>s
    </div>
    <div>| Pengiriman: <span id="deliveryDate" style="color:var(--accent-light); font-weight:bold;">...</span></div>
  </div>

  <nav class="navbar navbar-expand-sm navbar-light sticky-top" id="mainNav">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center" href="#home" style="font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary);">
        <img src="healthy secret logo.png" onerror="this.onerror=null; this.src='https://placehold.co/100x100?text=Logo';" alt="Logo" style="height: 60px; margin-right: 10px; border-radius: 6px;">
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarContent">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link active" href="#home">Home</a></li>
          <li class="nav-item"><a class="nav-link active" href="#menu-gallery">Menu PO</a></li>
          
          <li class="nav-item"><a class="nav-link text-info" href="secure-helpdesk.html">🤖 Healthy Bot</a></li>
          
          <li class="nav-item">
            <a class="nav-link active" href="#" onclick="toggleCart(); return false;" style="display: flex; align-items: center; gap: 5px;">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-cart-fill" viewBox="0 0 16 16" style="margin-bottom: 2px;">
                <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
              </svg>
              <span>Cart</span>
              <span id="cart-count" style="background:#ffda79; color:#333; padding:0 6px; border-radius:50%; font-size:12px; font-weight:bold;">0</span>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <section class="hero-slider" id="home"> 
    <div class="slides" id="heroSlides">
      <img src="Soto.jpeg" onerror="this.style.display='none'" class="slide-img" />
      <img src="NasiBakar.jpeg" onerror="this.style.display='none'" class="slide-img" />
      <img src="Takoyaki.jpeg" onerror="this.style.display='none'" class="slide-img" />
      <img src="VeganChasio.jpeg" onerror="this.style.display='none'" class="slide-img" />
      <img src="Onigiri.jpeg" onerror="this.style.display='none'" class="slide-img" />
      <img src="Misop.jpeg" onerror="this.style.display='none'" class="slide-img" />
      <img src="Liwet.jpeg" onerror="this.style.display='none'" class="slide-img" />
    </div>

    <div class="hero-text" data-aos="zoom-in" data-aos-duration="1000">
      <h1 style="font-family: 'Poppins', sans-serif; font-size: 3rem; font-weight: 700; color: #ffda79;">
        Healthy Secret 🌿
      </h1>
      <p style="font-family: Poppins, sans-serif" >
        <b>PRE-ORDER SYSTEM OPEN</b><br>
        Nikmati kelezatan makanan vegan yang sehat dan higienis. 
        Dibuat fresh sesuai pesanan (Made by Order).
      </p>
      <a href="#menu-gallery" class="btn-hero">Ikut PO Sekarang</a>
    </div>
  </section>

  <section class="features">
    <div class="feature-container">
      <div class="feature-box" data-aos="fade-up">
        <div class="icon">🌿</div> <h3>100% Vegan</h3>
        <p>Bahan nabati pilihan terbaik, aman untuk kesehatan.</p>
      </div>
      <div class="feature-box" data-aos="fade-up" data-aos-delay="100">
        <div class="icon">✨</div> <h3>Made by Order</h3>
        <p>Hanya dimasak saat PO, menjamin kesegaran maksimal.</p>
      </div>
      <div class="feature-box" data-aos="fade-up" data-aos-delay="200">
        <div class="icon">📅</div> <h3>PO Mingguan</h3>
        <p>Pesan dalam 4 hari, pengiriman serentak di hari ke-7.</p>
      </div>
    </div>
  </section>

  <section class="testimonials">
    <h2 data-aos="fade-up">Customer Testimonials 🌟</h2>
    <div class="testimonial-grid">
      <div class="testi-card" data-aos="fade-up" data-aos-delay="100">
        <p>“非常好吃”</p> <h4>- Lim Kun Cui</h4>
      </div>
      <div class="testi-card" data-aos="fade-up" data-aos-delay="200">
        <p>“Best Vegan food ive ever had!!”</p> <h4>- Moriarti</h4>
      </div>
      <div class="testi-card" data-aos="fade-up" data-aos-delay="300">
        <p>“Vegetarian yang terenak yang pernah saya coba”</p> <h4>- Supratman</h4>
      </div>
    </div>
  </section>

  <section class="gallery" id="menu-gallery">
    <h2 data-aos="fade-up">Highlight Menu 🌿</h2>
    
    <div style="display:flex; align-items:center; justify-content:center; gap:12px;">
      <button id="btnLeft" style="padding:10px 14px; border-radius:8px; border:none; background:#0a74da; color:#fff; cursor:pointer; font-size:18px;">←</button>

      <div id="menuScroll">
        <div class="slide">
          <img src="Soto.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Soto'" alt="Nasi Soto">
          <h3>Nasi Soto</h3> <p>Rp 30.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-soto')">Lihat Detail ➜</button>
        </div>
        <div class="slide">
          <img src="Liwet.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Liwet'" alt="Nasi Liwet">
          <h3>Nasi Liwet</h3> <p>Rp 30.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-liwet')">Lihat Detail ➜</button>
        </div>
        <div class="slide">
          <img src="Misop.jpeg" onerror="this.src='https://placehold.co/400x300?text=Mie+Sop'" alt="Mie Sop">
          <h3>Mie Sop</h3> <p>Rp 25.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-misop')">Lihat Detail ➜</button>
        </div>
        <div class="slide">
          <img src="NasiBakar.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Bakar'" alt="Nasi Bakar">
          <h3>Nasi Bakar</h3> <p>Rp 25.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-bakar')">Lihat Detail ➜</button>
        </div>
        <div class="slide">
          <img src="Onigiri.jpeg" onerror="this.src='https://placehold.co/400x300?text=Onigiri'" alt="Onigiri">
          <h3>Onigiri</h3> <p>Rp 18.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-onigiri')">Lihat Detail ➜</button>
        </div>
        <div class="slide">
          <img src="Takoyaki.jpeg" onerror="this.src='https://placehold.co/400x300?text=Takoyaki'" alt="Takoyaki">
          <h3>Takoyaki</h3> <p>Rp 40.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-takoyaki')">Lihat Detail ➜</button>
        </div>
        <div class="slide">
          <img src="VeganChasio.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Chasio'" alt="Nasi Chasio">
          <h3>Nasi Chasio</h3> <p>Rp 25.000</p>
          <button class="card-btn" onclick="scrollToMenu('target-chasio')">Lihat Detail ➜</button>
        </div>
      </div>

      <button id="btnRight" style="padding:10px 14px; border-radius:8px; border:none; background:#0a74da; color:#fff; cursor:pointer; font-size:18px;">→</button>
    </div>
  </section>

  <script>
  (function(){
    const container = document.getElementById('menuScroll');
    const btnL = document.getElementById('btnLeft');
    const btnR = document.getElementById('btnRight');
    if (!container) return;
    function getScrollAmount() { return Math.round(container.clientWidth * 0.8); }
    function doScrollLeft() { container.scrollBy({ left: -getScrollAmount(), behavior: 'smooth' }); }
    function doScrollRight() { container.scrollBy({ left: getScrollAmount(), behavior: 'smooth' }); }
    btnL.addEventListener('click', doScrollLeft);
    btnR.addEventListener('click', doScrollRight);
  })();
  </script>

  <section class="menu-section">
    <h2 data-aos="fade-up">Batch PO Minggu Ini ✨</h2>
    <p style="margin-bottom:40px; color:#666;">
      Pengiriman: <b style="color:var(--primary)" id="deliveryDateTarget">...</b>
    </p>
    
    <div class="menu-grid">
      
      <div class="menu-card" id="target-soto" data-open="true" data-aos="fade-up">
        <span class="status-badge"></span>
        <img src="Soto.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Soto'" alt="Nasi Soto">
        <div class="card-body">
          <h3>Nasi Soto</h3> <span class="price">Rp 30.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Nasi Soto"
                  data-komposisi="Nasi putih, ayam suwir vegan (kedelai), bihun, tauge, kol, tomat, dan kuah soto kuning kaya rempah tanpa santan."
                  data-testi="&quot;Kuahnya segar banget, beneran gak kerasa kalau ini vegan!&quot; - Rina M."
                  data-stok="15">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-soto" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Nasi Soto', 30000, 'qty-soto')">+ Pre-Order</button>
          </div>
        </div>
      </div>

      <div class="menu-card" id="target-liwet" data-open="false" data-aos="fade-up" data-aos-delay="100">
        <span class="status-badge"></span>
        <img src="Liwet.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Liwet'" alt="Nasi Liwet">
        <div class="card-body">
          <h3>Nasi Liwet</h3> <span class="price">Rp 30.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Nasi Liwet"
                  data-komposisi="Nasi gurih dimasak dengan santan & rempah pilihan, tempe orek, ikan asin nabati, sambal terasi vegan, dan lalapan segar."
                  data-testi="&quot;Wanginya luar biasa, comfort food banget buat makan siang.&quot; - Andi T."
                  data-stok="12">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-liwet" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Nasi Liwet', 30000, 'qty-liwet')">+ Pre-Order</button>
          </div>
        </div>
      </div>

      <div class="menu-card" id="target-misop" data-open="true" data-aos="fade-up" data-aos-delay="200">
        <span class="status-badge"></span>
        <img src="Misop.jpeg" onerror="this.src='https://placehold.co/400x300?text=Mie+Sop'" alt="Mie Sop">
        <div class="card-body">
          <h3>Mie Sop Medan</h3> <span class="price">Rp 25.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Mie Sop Medan"
                  data-komposisi="Mie kuning, bihun, bakso jamur kenyal, tahu potong dadu, disiram kuah kaldu rempah kapulaga & kayu manis khas Medan."
                  data-testi="&quot;Rasa rempahnya otentik Medan banget, bakso jamurnya kenyal banget!&quot; - Sarah"
                  data-stok="0">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-misop" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Mie Sop', 25000, 'qty-misop')">+ Pre-Order</button>
          </div>
        </div>
      </div>

      <div class="menu-card" id="target-bakar" data-open="false" data-aos="fade-up">
        <span class="status-badge"></span>
        <img src="NasiBakar.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Bakar'" alt="Nasi Bakar">
        <div class="card-body">
          <h3>Nasi Bakar</h3> <span class="price">Rp 25.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Nasi Bakar"
                  data-komposisi="Nasi gurih berbumbu rempah, isian jamur suwir pedas, kemangi segar, dibungkus daun pisang lalu dipanggang."
                  data-testi="&quot;Aroma daun pisang bakarnya bikin nagih, isian jamurnya melimpah!&quot; - Dodi"
                  data-stok="10">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-bakar" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Nasi Bakar', 25000, 'qty-bakar')">+ Pre-Order</button>
          </div>
        </div>
      </div>

      <div class="menu-card" id="target-onigiri" data-open="true" data-aos="fade-up" data-aos-delay="100">
        <span class="status-badge"></span>
        <img src="Onigiri.jpeg" onerror="this.src='https://placehold.co/400x300?text=Onigiri'" alt="Onigiri">
        <div class="card-body">
          <h3>Onigiri</h3> <span class="price">Rp 18.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Onigiri"
                  data-komposisi="Nasi kepal ala Jepang menggunakan beras premium, dibalut nori renyah, dengan isian tuna nabati mayo khas Healthy Secret."
                  data-testi="&quot;Paling pas buat sarapan cepat di jalan, isiannya full banget!&quot; - Jessica"
                  data-stok="30">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-onigiri" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Onigiri', 18000, 'qty-onigiri')">+ Pre-Order</button>
          </div>
        </div>
      </div>

      <div class="menu-card" id="target-takoyaki" data-open="false" data-aos="fade-up" data-aos-delay="200">
        <span class="status-badge"></span>
        <img src="Takoyaki.jpeg" onerror="this.src='https://placehold.co/400x300?text=Takoyaki'" alt="Takoyaki">
        <div class="card-body">
          <h3>Takoyaki</h3> <span class="price">Rp 40.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Takoyaki"
                  data-komposisi="Bola-bola tepung ala Jepang yang lembut, berisi potongan gurita vegan (konyaku), disiram saus takoyaki, vegan mayo, dan aonori."
                  data-testi="&quot;Gak nyangka versi vegannya bisa seenak dan semirip ini sama aslinya.&quot; - Kevin"
                  data-stok="25">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-takoyaki" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Takoyaki', 40000, 'qty-takoyaki')">+ Pre-Order</button>
          </div>
        </div>
      </div>

      <div class="menu-card" id="target-chasio" data-open="true" data-aos="fade-up">
        <span class="status-badge"></span>
        <img src="VeganChasio.jpeg" onerror="this.src='https://placehold.co/400x300?text=Nasi+Chasio'" alt="Nasi Chasio">
        <div class="card-body">
          <h3>Nasi Chasio</h3> <span class="price">Rp 25.000</span>
          
          <button class="btn-overview overview-btn" 
                  data-name="Nasi Chasio"
                  data-komposisi="Nasi putih hangat dengan topping irisan daging chasio vegan (terbuat dari gluten) yang dipanggang dengan madu dan saus manis gurih."
                  data-testi="&quot;Tekstur chasionya dapet banget, bumbu manis gurihnya pas di lidah.&quot; - Lina"
                  data-stok="18">
            Overview
          </button>
          
          <div class="action-row">
            <input type="number" id="qty-chasio" class="qty-input" value="1" min="1">
            <button class="btn-pesan" onclick="addToCart('Nasi Chasio', 25000, 'qty-chasio')">+ Pre-Order</button>
          </div>
        </div>
      </div>

    </div>
  </section>


  <footer>
    <p>Created By TeamDLOV 2024</p>
    <a href="privacy-policy.html" style="color: #ffda79; text-decoration: none; font-size: 14px;">🛡️ Kebijakan Privasi & Keamanan Data</a>
  </footer>

  <a href="https://wa.me/62818895488?text=Halo%2C%20saya%20mau%20pesan%20menu" class="wa-btn">WhatsApp</a>

  <div id="popup" class="cart-overlay">
    <div class="popup-content cart-box" style="max-width: 450px;">
      <div class="popup-header cart-header">
        <h3 id="popupTitle" style="margin: 0; font-size: 1.2rem;">Detail Menu</h3> 
        <button onclick="closePopup()" class="close-icon" style="background:none; border:none; color:white; font-size:1.5rem; cursor:pointer;">×</button>
      </div>
      <div class="popup-body cart-body" style="text-align: left;">
        
        <h5 style="color: var(--primary); font-weight: bold; font-size: 15px;">🥗 Komposisi:</h5>
        <p id="popupKomposisi" style="font-size: 14px; color: #555; line-height: 1.6;"></p>

        <h5 style="color: var(--primary); font-weight: bold; font-size: 15px; margin-top: 20px;">💬 Customer Testimonial:</h5>
        <div style="background: #f8faff; padding: 12px; border-left: 4px solid var(--accent); border-radius: 6px; font-style: italic; font-size: 13.5px; color: #666;" id="popupTesti">
        </div>

        <h5 style="color: var(--primary); font-weight: bold; font-size: 15px; margin-top: 20px;">📦 Sisa Stok (QTY):</h5>
        <p id="popupStok" style="font-size: 15px; font-weight: bold; color: #d9534f; background: #fff3f3; display: inline-block; padding: 5px 12px; border-radius: 5px;"></p>

      </div>
      <div class="popup-footer cart-footer">
        <button onclick="closePopup()" class="btn-close-modal">Tutup Detail</button>
      </div>
    </div>
  </div>

  <div id="cartModal" class="cart-overlay">
    <div class="cart-box">
      <div class="cart-header">
        <h3>Daftar Pesanan (PO)</h3> <button onclick="toggleCart()" class="close-btn">×</button>
      </div>
      <div id="cartList" class="cart-body">
        <p style="text-align:center; color:#888;">Keranjang PO kosong.</p>
      </div>
      <div class="cart-footer">
        <div class="buyer-form">
            <label>👤 Nama Pemesan:</label>
            <input type="text" id="buyer-name" placeholder="Contoh: Budi Santoso" required>
            
            <label>📍 Alamat Lengkap / Catatan:</label>
            <textarea id="buyer-address" rows="2" placeholder="Contoh: Jl. Merdeka No 10, tolong jangan pedas..." required></textarea>
        </div>
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h4 style="margin:0;">Total:</h4>
            <h4 style="margin:0; color:var(--primary);"><span id="cartTotal">Rp 0</span></h4>
        </div>
        <button onclick="checkoutWA()" class="checkout-btn">🚀 Kirim Pesanan ke WhatsApp</button>
      </div>
    </div>
  </div>

  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  
  <script>
    // ==========================================
    // ⚙️ PUSAT KONTROL TOKO
    // ==========================================
    const PO_CONFIG = {
        closeDate: "2026-03-06T00:00:00", 
        deliveryText: "Selasa, 13 Maret 2026",
        waNumber: "62818895488" 
    };

    // ==========================================
    // 🔧 LOGIC SYSTEM & DYNAMIC INVENTORY
    // ==========================================
    
    // VARIABEL GLOBAL UNTUK MENYIMPAN STOK
    let cart = JSON.parse(localStorage.getItem('shoppingCart')) || [];
    let INVENTORY = {};

    // 1. HELPER: Toast Notification (Pengganti Alert)
    function showToast(message) {
        const container = document.getElementById('toast-container');
        const el = document.createElement('div');
        el.className = 'toast-msg';
        el.innerHTML = `<span>✅</span> ${message}`;
        container.appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    // 2. INIT & PO LOGIC
    window.addEventListener("load", function() {
      // Hilangkan Preloader
      document.getElementById('preloader').style.opacity = '0';
      setTimeout(() => { document.getElementById('preloader').style.display = 'none'; }, 500);
      
      // MENARIK DATA AMAN DARI PHP SESSION (BUKAN LOCALSTORAGE LAGI)
      const bName = document.getElementById('buyer-name');
      const bAddress = document.getElementById('buyer-address');
      
      if(bName) bName.value = "<?php echo htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8'); ?>";
      if(bAddress) bAddress.value = "<?php echo htmlspecialchars($user_address, ENT_QUOTES, 'UTF-8'); ?>";

      // BUILD INVENTORY DATABASE DARI HTML SAAT HALAMAN DIMUAT
      document.querySelectorAll('.overview-btn').forEach(btn => {
          let name = btn.getAttribute('data-name');
          let stok = parseInt(btn.getAttribute('data-stok'));
          INVENTORY[name] = stok;
      });

      // Init Animations
      AOS.init({ duration: 1000, once: true, offset: 100 });
      
      updateDeliveryInfo();
      startCountdown();    
      checkPOStatus();      
      
      updateCartUI();
    });

    function updateDeliveryInfo() {
      document.getElementById('deliveryDate').innerText = PO_CONFIG.deliveryText;
      document.getElementById('deliveryDateTarget').innerText = PO_CONFIG.deliveryText;
    }

    // FUNGSI UNTUK MENGHITUNG SISA STOK REAL-TIME
    function getAvailableStock(name) {
        let initialStok = INVENTORY[name] || 0;
        let itemInCart = cart.find(i => i.name === name);
        let inCartQty = itemInCart ? itemInCart.qty : 0;
        return initialStok - inCartQty;
    }

    // 3. COUNTDOWN TIMER
    function startCountdown() {
      const deadline = new Date(PO_CONFIG.closeDate).getTime();

      const timer = setInterval(() => {
        const now = new Date().getTime();
        const diff = deadline - now;

        if (diff <= 0) {
            clearInterval(timer);
            document.getElementById('countdown').innerHTML = "<span style='color:#ff6b6b; font-weight:bold;'>PO DITUTUP</span>";
            document.getElementById('banner-text').innerText = "🚫 BATCH CLOSED";
            checkPOStatus(); 
            return;
        }

        const d = Math.floor(diff / (1000 * 60 * 60 * 24));
        const h = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const s = Math.floor((diff % (1000 * 60)) / 1000);
        
        document.getElementById('days').innerText = d;
        document.getElementById('hours').innerText = h < 10 ? '0' + h : h;
        document.getElementById('minutes').innerText = m < 10 ? '0' + m : m;
        document.getElementById('seconds').innerText = s < 10 ? '0' + s : s;
      }, 1000);
    }

    // 4. CEK STATUS MENU
    function checkPOStatus() {
      const now = new Date().getTime();
      const deadline = new Date(PO_CONFIG.closeDate).getTime();
      const isTimeOver = now >= deadline; 

      const cards = document.querySelectorAll('.menu-card');
      cards.forEach(card => {
        const isManualOpen = card.getAttribute('data-open') === 'true';
        const badge = card.querySelector('.status-badge');
        const btn = card.querySelector('.btn-pesan');
        const input = card.querySelector('.qty-input');

        if (isTimeOver || !isManualOpen) {
          card.classList.add('closed'); 
          badge.innerText = "CLOSED";
          badge.classList.remove("badge-open");
          badge.classList.add("badge-closed");
          
          btn.innerText = isTimeOver ? "PO Ditutup" : "Tidak Tersedia";
          btn.disabled = true;
          if(input) input.disabled = true;
        } else {
          card.classList.remove('closed');
          badge.innerText = "OPEN PO";
          badge.classList.add("badge-open");
          badge.classList.remove("badge-closed");
          
          btn.innerText = "+ Pre-Order";
          btn.disabled = false;
          if(input) input.disabled = false;
        }
      });
    }

    // 5. NAVBAR SCROLL
    window.addEventListener('scroll', function() {
      const navbar = document.querySelector('.navbar');
      if (window.scrollY > 50) navbar.classList.add('scrolled');
      else navbar.classList.remove('scrolled');
    });

    // 6. HERO SLIDER AUTO
    let heroIndex = 0;
    const heroImages = document.querySelectorAll('.slide-img');
    if(heroImages.length > 0) {
        function heroSlider() {
          heroImages.forEach(img => img.style.opacity = 0);
          heroImages[heroIndex].style.opacity = 1;
          heroIndex = (heroIndex + 1) % heroImages.length;
        }
        setInterval(heroSlider, 4000); heroSlider();
    }

    // 7. SCROLL TO MENU
    function scrollToMenu(elementId) {
      const element = document.getElementById(elementId);
      if (element) {
        element.scrollIntoView({ behavior: 'smooth', block: 'center' });
        element.style.transition = "0.3s";
        element.style.transform = "scale(1.05)";
        element.style.border = "2px solid #0a74da";
        setTimeout(() => { element.style.transform = "scale(1)"; element.style.border = "none"; }, 1500);
      }
    }

    // ==========================================
    // 8. LOGIKA OVERVIEW POPUP & STOK REAL-TIME
    // ==========================================
    document.querySelectorAll('.overview-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const name = btn.getAttribute('data-name');
        const komposisi = btn.getAttribute('data-komposisi');
        const testi = btn.getAttribute('data-testi');
        
        // Menarik data sisa stok yang telah dikalkulasi
        const currentStok = getAvailableStock(name);

        document.getElementById('popupTitle').innerText = name;
        document.getElementById('popupKomposisi').innerText = komposisi;
        document.getElementById('popupTesti').innerHTML = testi;
        document.getElementById('popupStok').innerText = currentStok + " Pcs";

        document.getElementById('popup').style.display = 'block';
      });
    });

    function closePopup() { 
        document.getElementById('popup').style.display = 'none'; 
    }

    // 9. SHOPPING CART LOGIC (WITH PERSISTENCE)
    function saveCart() {
        localStorage.setItem('shoppingCart', JSON.stringify(cart));
    }

    function addToCart(name, price, qtyId) {
      const now = new Date().getTime();
      const deadline = new Date(PO_CONFIG.closeDate).getTime();
      if(now >= deadline) {
          showToast("❌ Maaf, Periode PO sudah ditutup!");
          return;
      }

      const qtyInput = document.getElementById(qtyId);
      let qty = parseInt(qtyInput.value);
      
      if(isNaN(qty) || qty < 1) {
        showToast("⚠️ Jumlah pesanan minimal 1");
        return;
      }

      // ===============================================
      // FITUR BARU: PROTEKSI OVERSELLING STOK REAL-TIME
      // ===============================================
      const availableStok = getAvailableStock(name);
      if (qty > availableStok) {
          showToast(`❌ Gagal! Sisa stok ${name} hanya ${availableStok} Pcs.`);
          return; // Menghentikan eksekusi jika stok tidak cukup
      }

      const existingItem = cart.find(item => item.name === name);
      
      if (existingItem) {
        existingItem.qty += qty; 
      } else {
        cart.push({ name: name, price: price, qty: qty }); 
      }

      saveCart(); 
      updateCartUI();
      showToast(`${name} (${qty}x) masuk Keranjang!`);
      qtyInput.value = 1;
    }

    function updateCartUI() {
      let totalItems = cart.reduce((acc, item) => acc + item.qty, 0);
      document.getElementById('cart-count').innerText = totalItems;

      let listHtml = ''; 
      let totalHarga = 0;

      if(cart.length === 0) {
        listHtml = '<p style="text-align:center; color:#888; margin-top:20px;">Keranjang PO kosong.</p>';
      } else {
        cart.forEach((item, index) => {
          let subtotal = item.price * item.qty;
          totalHarga += subtotal;
          
          listHtml += `
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding:10px 0;">
              <div>
                <div style="font-weight:600;">${item.name}</div>
                <div style="font-size:13px; color:#555;">${item.qty} x Rp ${item.price.toLocaleString('id-ID')}</div>
              </div>
              <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-weight:bold;">Rp ${subtotal.toLocaleString('id-ID')}</span>
                <span onclick="hapusItem(${index})" style="color:red; cursor:pointer; font-weight:bold; font-size:18px;">×</span>
              </div>
            </div>`;
        });
      }
      document.getElementById('cartList').innerHTML = listHtml;
      document.getElementById('cartTotal').innerText = 'Rp ' + totalHarga.toLocaleString('id-ID');
    }

    function hapusItem(index) { 
        cart.splice(index, 1); 
        saveCart(); 
        updateCartUI(); 
    }

    function toggleCart() {
      let modal = document.getElementById('cartModal');
      modal.style.display = (modal.style.display === 'block') ? 'none' : 'block';
    }

    function checkoutWA() {
      if(cart.length === 0) return showToast("⚠️ Keranjang kosong!");
      
      const now = new Date().getTime();
      const deadline = new Date(PO_CONFIG.closeDate).getTime();
      if(now >= deadline) return showToast("❌ Maaf, Waktu PO sudah habis!");

      // VALIDASI FORM NAMA & ALAMAT
      const name = document.getElementById('buyer-name').value;
      const address = document.getElementById('buyer-address').value;

      if(!name || !address) {
          showToast("⚠️ Mohon lengkapi Nama & Alamat dulu ya!");
          // Highlight input
          document.getElementById('buyer-name').style.border = "1px solid red";
          document.getElementById('buyer-address').style.border = "1px solid red";
          return;
      }

      let msg = `Halo Admin Healthy Secret, saya mau ikut PO Batch ini:%0A%0A`;
      msg += `👤 *Nama:* ${name}%0A`;
      msg += `📍 *Alamat:* ${address}%0A`;
      msg += `--------------------------------%0A`;
      msg += `*DAFTAR PESANAN:*%0A`;
      
      let total = 0;
      
      cart.forEach(item => {
        let subtotal = item.price * item.qty;
        msg += `- ${item.name} (${item.qty}x) : Rp ${subtotal.toLocaleString('id-ID')}%0A`;
        total += subtotal;
      });
      
      const deliveryDate = document.getElementById('deliveryDate').innerText;
      msg += `--------------------------------%0A`;
      msg += `*TOTAL TAGIHAN: Rp ${total.toLocaleString('id-ID')}*%0A`;
      msg += `*Estimasi Pengiriman: ${deliveryDate}*%0A%0A`;
      msg += `Mohon info pembayarannya ya. Terima kasih!`;
      
      // Kirim ke WA
      window.open(`https://wa.me/${PO_CONFIG.waNumber}?text=${msg}`);
    }
  </script>

</body>
</html>