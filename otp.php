<?php
session_start();

// Mencegah Bypass URL (Harus lewat index dulu)
if (!isset($_SESSION['user_data'])) {
    header("Location: index.php");
    exit();
}

// Inisialisasi Rate Limiting di Server
if (!isset($_SESSION['otp_attempts'])) {
    $_SESSION['otp_attempts'] = 0;
}

// Generate OTP di server jika belum ada
if (!isset($_SESSION['server_otp'])) {
    $_SESSION['server_otp'] = (string) rand(1000, 9999);
}

$error_msg = "";
$lockout_active = false;
$time_left = 0;

// Logika Lockout (Jika Gagal >= 3 kali)
if ($_SESSION['otp_attempts'] >= 3) {
    if (!isset($_SESSION['lockout_time'])) {
        $_SESSION['lockout_time'] = time() + 30; // Kunci 30 Detik
    }
    
    $time_left = $_SESSION['lockout_time'] - time();
    if ($time_left > 0) {
        $lockout_active = true;
    } else {
        // Reset setelah 30 detik
        $_SESSION['otp_attempts'] = 0;
        unset($_SESSION['lockout_time']);
    }
}

// Validasi Form
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$lockout_active) {
    $input_otp = $_POST['inputOTP'];
    
    if ($input_otp === $_SESSION['server_otp']) {
        $_SESSION['is_verified'] = true;
        // Berhasil, lanjut ke Main
        header("Location: main.php");
        exit();
    } else {
        $_SESSION['otp_attempts']++;
        if ($_SESSION['otp_attempts'] >= 3) {
            header("Refresh:0"); // Refresh untuk memicu UI Lockout
            exit();
        } else {
            $error_msg = "❌ Kode OTP Salah! (Percobaan gagal: " . $_SESSION['otp_attempts'] . "/3)";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP - Healthy Secret</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0a74da; --accent: #d4af37; --light-bg: #f9fbfd; --wa-green: #25D366; }
        body { background-color: var(--light-bg); font-family: 'Poppins', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; position: relative; overflow: hidden; }
        .floating-shape { position: absolute; border-radius: 50%; filter: blur(80px); z-index: 1; opacity: 0.5; animation: float 10s infinite alternate; }
        .shape-1 { top: -10%; left: -10%; width: 500px; height: 500px; background: rgba(212, 175, 55, 0.2); }
        .shape-2 { bottom: -10%; right: -5%; width: 400px; height: 400px; background: rgba(10, 116, 218, 0.15); }
        @keyframes float { 0% { transform: translateY(0); } 100% { transform: translateY(30px); } }

        .auth-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); padding: 40px 30px; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.08); width: 100%; max-width: 400px; text-align: center; position: relative; z-index: 10; border: 1px solid rgba(255,255,255,0.5); }
        .icon-lock { font-size: 40px; background: #eef2ff; width: 80px; height: 80px; line-height: 80px; border-radius: 50%; margin: 0 auto 20px auto; color: var(--primary); }
        .otp-input { letter-spacing: 20px; font-size: 2rem; text-align: center; font-weight: bold; border-radius: 12px; padding: 15px; border: 2px solid #ddd; color: var(--primary); transition: 0.3s; }
        .otp-input:focus { border-color: var(--wa-green); outline: none; box-shadow: 0 0 0 4px rgba(37, 211, 102, 0.1); }
        .btn-wa { background: var(--wa-green); color: white; border: none; border-radius: 50px; padding: 12px; font-weight: 600; font-size: 15px; transition: 0.3s; width: 100%; margin-top: 10px;}
        .btn-wa:hover { background: #20bd5a; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3); }
        .btn-wa:disabled { background: #dc3545 !important; cursor: not-allowed; transform: none; box-shadow: none; }
    </style>
</head>
<body>
    <div class="floating-shape shape-1"></div>
    <div class="floating-shape shape-2"></div>

    <div class="auth-card">
        <div class="icon-lock">🔐</div>
        <h4 class="fw-bold mb-2" style="color: var(--primary);">Verifikasi Akun</h4>
        
        <div class="alert alert-success small mb-4 text-start" style="border-radius: 10px; border-left: 4px solid var(--wa-green);">
            Kode OTP rahasia telah dikirimkan ke nomor WhatsApp:<br>
            <b class="fs-6 text-dark mt-1 d-block"><?php echo $_SESSION['user_data']['phone']; ?></b>
        </div>

        <?php if ($error_msg): ?>
            <div class="alert alert-danger small mb-3 py-2"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-4">
                <input type="number" name="inputOTP" class="form-control otp-input mx-auto" placeholder="••••" maxlength="4" <?php echo $lockout_active ? 'disabled' : 'required'; ?>>
            </div>
            
            <?php if ($lockout_active): ?>
                <button type="button" class="btn-wa" disabled id="lockBtn">Sistem Terkunci (<?php echo $time_left; ?>s)</button>
                <div class="small text-danger mt-2 fw-bold">🚨 SECURITY ALERT: Terdeteksi potensi Brute Force Attack.</div>
            <?php else: ?>
                <button type="submit" class="btn-wa">Verifikasi & Masuk</button>
            <?php endif; ?>
        </form>

        <a href="index.php" class="btn btn-link w-100 mt-3 text-decoration-none text-muted small">Bukan nomor Anda? Kembali.</a>
    </div>

    <script>
        // Simulasi pengiriman WA untuk keperluan demo presentasi (Kode OTP ditarik langsung dari PHP server)
        window.addEventListener('load', function() {
            <?php if(!$lockout_active && $_SESSION['otp_attempts'] == 0): ?>
            setTimeout(() => { 
                alert(`[SIMULASI PESAN WHATSAPP SERVER]\n\nPesan dari Backend Healthy Secret:\n"Halo <?php echo $_SESSION['user_data']['name']; ?>, kode OTP Anda adalah: <?php echo $_SESSION['server_otp']; ?>. Jangan berikan kode ini ke siapapun."`); 
            }, 800);
            <?php endif; ?>
        });

        // Script untuk menghitung mundur Lockout UI
        <?php if ($lockout_active): ?>
        let timeLeft = <?php echo $time_left; ?>;
        const btn = document.getElementById('lockBtn');
        let timer = setInterval(() => {
            timeLeft--;
            btn.innerText = `Sistem Terkunci (${timeLeft}s)`;
            if(timeLeft <= 0) {
                clearInterval(timer);
                window.location.reload(); // Refresh untuk membuka kunci
            }
        }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>