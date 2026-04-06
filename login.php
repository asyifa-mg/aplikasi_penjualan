<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
include 'config/koneksi.php';

if (isset($_POST['login'])) {
    // Validasi CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Prepared Statement untuk mencegah SQL Injection
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM admin WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row    = mysqli_fetch_assoc($result);

    if ($row && password_verify($password, $row['password'])) {
        session_regenerate_id(true);
        // Simpan data ke session
        $_SESSION['username'] = $row['username'];   // ini yang dipakai di kolom kasir
        $_SESSION['role']     = $row['role'];       // simpan role

        // Redirect ke halaman utama
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Aplikasi Penjualan</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #1a1a2e 0%, #16213e 40%, #0f3460 100%);
      position: relative;
      overflow: hidden;
    }

    /* Animated background orbs using the palette */
    body::before,
    body::after {
      content: '';
      position: absolute;
      border-radius: 50%;
      filter: blur(80px);
      opacity: 0.35;
      animation: floatOrb 8s ease-in-out infinite;
    }

    body::before {
      width: 400px;
      height: 400px;
      background: radial-gradient(circle, #4A8BDF, #3a70b8);
      top: -100px;
      right: -100px;
      animation-delay: 0s;
    }

    body::after {
      width: 350px;
      height: 350px;
      background: radial-gradient(circle, #A0006D, #c0007e);
      bottom: -80px;
      left: -80px;
      animation-delay: -4s;
    }

    @keyframes floatOrb {
      0%, 100% { transform: translate(0, 0) scale(1); }
      33% { transform: translate(30px, -30px) scale(1.05); }
      66% { transform: translate(-20px, 20px) scale(0.95); }
    }

    .login-wrapper {
      position: relative;
      z-index: 10;
      width: 100%;
      max-width: 420px;
      padding: 20px;
    }

    .login-card {
      background: rgba(239, 250, 253, 0.08);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      border: 1px solid rgba(239, 250, 253, 0.15);
      border-radius: 24px;
      padding: 48px 40px 40px;
      box-shadow:
        0 8px 32px rgba(0, 0, 0, 0.3),
        inset 0 1px 0 rgba(239, 250, 253, 0.12);
      animation: cardEntry 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    @keyframes cardEntry {
      from {
        opacity: 0;
        transform: translateY(30px) scale(0.96);
      }
      to {
        opacity: 1;
        transform: translateY(0) scale(1);
      }
    }

    /* Logo / Icon */
    .login-logo {
      text-align: center;
      margin-bottom: 32px;
    }

    .login-logo .icon-circle {
      width: 72px;
      height: 72px;
      border-radius: 20px;
      background: linear-gradient(135deg, #4A8BDF 0%, #A0006D 100%);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 16px;
      box-shadow: 0 8px 24px rgba(74, 139, 223, 0.35);
      animation: iconPulse 3s ease-in-out infinite;
    }

    @keyframes iconPulse {
      0%, 100% { box-shadow: 0 8px 24px rgba(74, 139, 223, 0.35); }
      50% { box-shadow: 0 8px 40px rgba(160, 0, 109, 0.45); }
    }

    .login-logo .icon-circle i {
      font-size: 28px;
      color: #fff;
    }

    .login-logo h1 {
      font-size: 22px;
      font-weight: 700;
      color: #EFFAFD;
      letter-spacing: -0.3px;
      margin-bottom: 6px;
    }

    .login-logo p {
      font-size: 13px;
      color: rgba(239, 250, 253, 0.5);
      font-weight: 400;
    }

    /* Alert */
    .alert-error {
      background: rgba(239, 68, 68, 0.15);
      border: 1px solid rgba(239, 68, 68, 0.3);
      color: #fca5a5;
      padding: 12px 16px;
      border-radius: 12px;
      font-size: 13px;
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      gap: 10px;
      animation: shakeError 0.4s ease-in-out;
    }

    .alert-error i {
      font-size: 16px;
      color: #ef4444;
    }

    @keyframes shakeError {
      0%, 100% { transform: translateX(0); }
      20% { transform: translateX(-8px); }
      40% { transform: translateX(8px); }
      60% { transform: translateX(-4px); }
      80% { transform: translateX(4px); }
    }

    /* Form */
    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: rgba(239, 250, 253, 0.7);
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper i.input-icon {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: rgba(239, 250, 253, 0.3);
      font-size: 15px;
      transition: color 0.3s ease;
      pointer-events: none;
    }

    .input-wrapper input {
      width: 100%;
      padding: 14px 16px 14px 46px;
      background: rgba(239, 250, 253, 0.06);
      border: 1px solid rgba(239, 250, 253, 0.12);
      border-radius: 14px;
      color: #EFFAFD;
      font-size: 14px;
      font-family: 'Inter', sans-serif;
      outline: none;
      transition: all 0.3s ease;
    }

    .input-wrapper input::placeholder {
      color: rgba(239, 250, 253, 0.25);
    }

    .input-wrapper input:focus {
      border-color: rgba(74, 139, 223, 0.6);
      background: rgba(239, 250, 253, 0.1);
      box-shadow: 0 0 0 4px rgba(74, 139, 223, 0.15);
    }

    .input-wrapper input:focus ~ .input-icon {
      color: #4A8BDF;
    }

    /* Toggle password */
    .toggle-password {
      position: absolute;
      right: 16px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: rgba(239, 250, 253, 0.3);
      cursor: pointer;
      font-size: 15px;
      transition: color 0.3s ease;
      padding: 4px;
    }

    .toggle-password:hover {
      color: rgba(239, 250, 253, 0.7);
    }

    /* Button */
    .btn-login {
      width: 100%;
      padding: 14px;
      border: none;
      border-radius: 14px;
      background: linear-gradient(135deg, #4A8BDF 0%, #A0006D 100%);
      color: #EFFAFD;
      font-size: 15px;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      margin-top: 8px;
      letter-spacing: 0.3px;
    }

    .btn-login::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(239,250,253,0.15), transparent);
      transition: left 0.5s ease;
    }

    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(74, 139, 223, 0.4);
    }

    .btn-login:hover::before {
      left: 100%;
    }

    .btn-login:active {
      transform: translateY(0);
      box-shadow: 0 4px 15px rgba(160, 0, 109, 0.3);
    }

    .btn-login i {
      margin-right: 8px;
    }

    /* Footer */
    .login-footer {
      text-align: center;
      margin-top: 28px;
      padding-top: 20px;
      border-top: 1px solid rgba(239, 250, 253, 0.08);
    }

    .login-footer p {
      font-size: 12px;
      color: rgba(239, 250, 253, 0.3);
    }

    .login-footer .app-version {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      margin-top: 8px;
      font-size: 11px;
      color: rgba(239, 250, 253, 0.2);
    }

    .login-footer .app-version .dot {
      width: 4px;
      height: 4px;
      border-radius: 50%;
      background: #4A8BDF;
      display: inline-block;
      animation: blink 2s ease-in-out infinite;
    }

    @keyframes blink {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.3; }
    }

    /* Responsive */
    @media (max-width: 480px) {
      .login-card {
        padding: 36px 24px 32px;
        border-radius: 20px;
      }

      .login-logo .icon-circle {
        width: 60px;
        height: 60px;
        border-radius: 16px;
      }

      .login-logo .icon-circle i {
        font-size: 24px;
      }

      .login-logo h1 {
        font-size: 20px;
      }
    }

    /* Particles (subtle decoration) */
    .particles {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      z-index: 1;
      overflow: hidden;
    }

    .particle {
      position: absolute;
      width: 3px;
      height: 3px;
      background: rgba(239, 250, 253, 0.12);
      border-radius: 50%;
      animation: rise linear infinite;
    }

    @keyframes rise {
      0% {
        transform: translateY(100vh) scale(0);
        opacity: 0;
      }
      10% {
        opacity: 1;
      }
      90% {
        opacity: 1;
      }
      100% {
        transform: translateY(-10vh) scale(1);
        opacity: 0;
      }
    }
  </style>
</head>
<body>

  <!-- Floating particles -->
  <div class="particles" id="particles"></div>

  <div class="login-wrapper">
    <div class="login-card">
      <!-- Logo Section -->
      <div class="login-logo">
        <div class="icon-circle">
          <i class="fas fa-cash-register"></i>
        </div>
        <h1>Aplikasi Penjualan</h1>
        <p>Masuk ke dashboard untuk mengelola toko Anda</p>
      </div>

      <!-- Error Alert -->
      <?php if (!empty($error)) { ?>
        <div class="alert-error">
          <i class="fas fa-exclamation-circle"></i>
          <span><?= htmlspecialchars($error); ?></span>
        </div>
      <?php } ?>

      <!-- Login Form -->
      <form method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

        <div class="form-group">
          <label for="username">Username</label>
          <div class="input-wrapper">
            <input
              type="text"
              id="username"
              name="username"
              placeholder="Masukkan username"
              required
              autofocus
            >
            <i class="fas fa-user input-icon"></i>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-wrapper">
            <input
              type="password"
              id="password"
              name="password"
              placeholder="Masukkan password"
              required
            >
            <i class="fas fa-lock input-icon"></i>
            <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
              <i class="fas fa-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <button type="submit" name="login" class="btn-login">
          <i class="fas fa-sign-in-alt"></i>
          Masuk
        </button>
      </form>

      <!-- Footer -->
      <div class="login-footer">
        <p>&copy; <?= date('Y'); ?> Aplikasi Penjualan</p>
        <div class="app-version">
          <span class="dot"></span>
          <span>System Online &bull; v2.0</span>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Toggle password visibility
    function togglePassword() {
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eyeIcon');

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
      } else {
        passwordInput.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
      }
    }

    // Generate floating particles
    (function createParticles() {
      const container = document.getElementById('particles');
      const count = 20;

      for (let i = 0; i < count; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.width = particle.style.height = (Math.random() * 3 + 1) + 'px';
        particle.style.animationDuration = (Math.random() * 10 + 8) + 's';
        particle.style.animationDelay = (Math.random() * 10) + 's';
        container.appendChild(particle);
      }
    })();

    // Add focus animation to input wrappers
    document.querySelectorAll('.input-wrapper input').forEach(input => {
      input.addEventListener('focus', function() {
        const icon = this.closest('.input-wrapper').querySelector('.input-icon');
        if (icon) icon.style.color = '#4A8BDF';
      });
      input.addEventListener('blur', function() {
        const icon = this.closest('.input-wrapper').querySelector('.input-icon');
        if (icon) icon.style.color = 'rgba(239, 250, 253, 0.3)';
      });
    });
  </script>
</body>
</html>