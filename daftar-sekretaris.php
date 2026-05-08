<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$successMsg = '';
$errorMsg = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  $nama = trim($_POST['nama'] ?? '');
  $username = trim($_POST['username'] ?? '');
  $password = trim($_POST['password'] ?? '');
  $nama_kelas = trim($_POST['nama_kelas'] ?? '');
  if ($nama === '' || $username === '' || $password === '') {
    $errorMsg = 'Nama, username, dan password wajib diisi.';
  } else {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli('localhost','root','', 'absensi');
    if ($conn && !$conn->connect_errno) {
      if ($stmt = $conn->prepare('SELECT id_user FROM user WHERE username=? LIMIT 1')) {
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->fetch_assoc()) {
          $errorMsg = 'Username sudah digunakan.';
        }
        $stmt->close();
      }
      if ($errorMsg === '') {
        if ($stmt = $conn->prepare('INSERT INTO user(nama,username,password,nama_kelas) VALUES(?,?,?,?)')) {
          $stmt->bind_param('ssss', $nama, $username, $password, $nama_kelas);
          if ($stmt->execute()) {
            $successMsg = 'Pendaftaran berhasil. Silakan masuk menggunakan akun ini.';
            $_POST = [];
          } else {
            $errorMsg = 'Gagal menyimpan data.';
          }
          $stmt->close();
        } else {
          $errorMsg = 'Gagal menyiapkan query.';
        }
      }
      $conn->close();
    } else {
      $errorMsg = 'Tidak dapat terhubung ke database.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sekaura</title>
  <link rel="icon" type="image/svg+xml" href="assets/logo-N4.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <style>
    :root {
      --bg: #f5f7fb;
      --surface: #ffffff;
      --text: #334155;
      --muted: #64748b;
      --primary: #22c55e;
      --primary-600: #16a34a;
      --accent: #06b6d4;
      --warn: #f59e0b;
      --danger: #ef4444;
      --ring: rgba(34,197,94,.42);
      --shadow: 0 12px 30px rgba(2,6,23,.08);
      --card-radius: 16px;
      --border: rgba(148,163,184,.22);
    }

    html[data-theme="dark"] {
      --bg: #0b1220;
      --surface: #0f172a;
      --text: #e2e8f0;
      --muted: #94a3b8;
      --primary: #22c55e;
      --primary-600: #1aa34e;
      --accent: #06b6d4;
      --ring: rgba(34,197,94,.42);
      --shadow: 0 12px 30px rgba(0,0,0,.40);
      --border: rgba(148,163,184,.20);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 36px;
      background: linear-gradient(120deg, color-mix(in oklab, var(--accent) 80%, #0f172a 20%), color-mix(in oklab, var(--primary) 80%, #020617 20%));
      background-size: 180% 180%;
      animation: bg-pan 14s ease-in-out infinite alternate;
      margin: 0;
      overflow: auto;
    }

    html[data-theme="dark"] body {
      background: var(--bg);
    }

    /* Ambient blobs */
    body::before {
      content: "";
      position: fixed;
      right: -8%;
      bottom: 8%;
      width: 520px;
      height: 520px;
      background: radial-gradient(ellipse at center, color-mix(in oklab, var(--accent) 22%, transparent), transparent 60%);
      filter: blur(86px);
      opacity: .46;
      pointer-events: none;
      z-index: 0;
      animation: blob-pulse-1 16s ease-in-out infinite alternate;
    }

    body::after {
      content: "";
      position: fixed;
      left: -12%;
      top: 8%;
      width: 420px;
      height: 420px;
      background: radial-gradient(ellipse at center, color-mix(in oklab, var(--primary) 26%, transparent), transparent 60%);
      filter: blur(86px);
      opacity: .40;
      pointer-events: none;
      z-index: 0;
      animation: blob-pulse-2 18s ease-in-out infinite alternate;
    }

    @keyframes bg-pan {
      from { background-position: 0% 50%; }
      to { background-position: 100% 50%; }
    }

    @keyframes blob-pulse-1 {
      from { transform: translate3d(0,0,0) scale(1); }
      to { transform: translate3d(-18px,-10px,0) scale(1.08); }
    }

    @keyframes blob-pulse-2 {
      from { transform: translate3d(0,0,0) scale(1); }
      to { transform: translate3d(18px,10px,0) scale(1.06); }
    }

    /* Brand header - POSISI EXACT SAMA dengan login.php .hero .brand-left */
    .brand-header {
      position: fixed;
      top: 18px;
      left: 18px;
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 6px 10px;
      border-radius: 999px;
      background: rgba(15,23,42,.18);
      backdrop-filter: blur(18px);
      z-index: 100;
    }

    html[data-theme="dark"] .brand-header {
      background: rgba(15,23,42,.78);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .brand .logo {
      display: block;
      line-height: 0;
      background: transparent;
      border-radius: 0;
      box-shadow: none;
    }

    .brand .logo img {
      display: block;
      height: 32px;
      width: auto;
      object-fit: contain;
    }

    .brand-name {
      color: #fff;
      font-weight: 800;
      letter-spacing: .5px;
      font-size: 20px;
      text-transform: uppercase;
    }

    .theme-toggle {
      margin-left: 8px;
      width: 28px;
      height: 28px;
      border-radius: 999px;
      border: none;
      display: grid;
      place-items: center;
      background: rgba(255,255,255,.14);
      color: #fff;
      cursor: pointer;
      padding: 0;
      transition: background .2s ease, transform .2s ease, box-shadow .2s ease;
    }

    .theme-toggle i {
      font-size: 16px;
    }

    .theme-toggle:hover {
      background: rgba(255,255,255,.24);
      transform: translateY(-1px);
      box-shadow: 0 6px 14px rgba(15,23,42,.35);
    }

    html[data-theme="dark"] .theme-toggle {
      background: rgba(15,23,42,.9);
    }

    html[data-theme="dark"] .theme-toggle:hover {
      background: rgba(15,23,42,1);
    }

    /* Main container */
    .register-container {
      position: relative;
      z-index: 1;
      width: min(540px, 100%);
      animation: fadeUp .4s ease-out;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Card */
    .card {
      position: relative;
      border-radius: 18px;
      background: var(--surface);
      border: 1px solid var(--border);
      box-shadow: 0 32px 80px rgba(2,6,23,.22);
      color: var(--text);
      padding: 54px 52px;
    }

    html[data-theme="dark"] .card {
      background: rgba(15,23,42,.90);
      border: 1px solid rgba(148,163,184,.30);
      backdrop-filter: blur(10px);
      color: #e2e8f0;
      box-shadow: 0 32px 80px rgba(0,0,0,.60);
    }

    .card-icon {
      width: 52px;
      height: 52px;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
      display: grid;
      place-items: center;
      font-size: 24px;
      color: #fff;
      margin: 0 auto 12px;
    }

    .card h2 {
      text-align: center;
      margin: 0 0 14px;
      font-size: 22px;
      font-weight: 800;
    }

    .card-subtitle {
      text-align: center;
      color: var(--muted);
      font-size: 14px;
      margin-bottom: 28px;
    }

    /* Form */
    .form-group {
      margin-bottom: 18px;
    }

    .form-label {
      display: block;
      font-weight: 600;
      color: var(--text);
      margin-bottom: 8px;
      font-size: 14px;
    }

    .form-label .optional {
      color: var(--muted);
      font-weight: 500;
      font-size: 13px;
    }

    .field {
      position: relative;
      margin: 12px 0;
    }

    .field i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #93a3b8;
      font-size: 18px;
    }

    .input {
      width: 100%;
      padding: 16px 16px 16px 42px;
      border-radius: 14px;
      border: 2px solid color-mix(in oklab, var(--primary) 26%, #ffffff 74%);
      background: #fff;
      font-size: 16px;
      transition: box-shadow .18s ease, border-color .18s ease, background .18s ease;
      color: var(--text);
      font-family: inherit;
    }

    .input::placeholder {
      color: #93a3b8;
    }

    .input:hover {
      border-color: color-mix(in oklab, var(--primary) 46%, #ffffff 54%);
      box-shadow: 0 2px 10px rgba(2,6,23,.06);
    }

    .input:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px color-mix(in oklab, var(--primary) 28%, transparent);
    }

    html[data-theme="dark"] .input {
      background: rgba(255,255,255,.03);
      border-color: color-mix(in oklab, var(--primary) 38%, transparent);
      color: #e2e8f0;
    }

    .field .reveal {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      color: #93a3b8;
      cursor: pointer;
      width: 34px;
      height: 34px;
      border-radius: 8px;
      display: grid;
      place-items: center;
      transition: all .2s ease;
    }

    .field .reveal:hover {
      background: rgba(2,6,23,.06);
    }

    html[data-theme="dark"] .field .reveal:hover {
      background: rgba(255,255,255,.06);
    }

    /* Help text */
    .help-text {
      font-size: 12px;
      color: var(--muted);
      margin-top: 6px;
    }

    .help-error {
      color: #dc2626;
      font-size: 12px;
      margin-top: 6px;
      font-weight: 600;
    }

    .is-error {
      border-color: #fca5a5 !important;
      box-shadow: 0 0 0 3px rgba(239,68,68,.15) !important;
    }

    /* Buttons */
    .form-actions {
      display: flex;
      gap: 14px;
      margin-top: 18px;
    }

    .btn {
      padding: 13px 18px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 15px;
      cursor: pointer;
      transition: all .2s ease;
      border: none;
      font-family: inherit;
    }

    .btn.primary {
      flex: 1;
      position: relative;
      background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
      color: #fff;
      box-shadow: 0 10px 28px color-mix(in oklab, var(--primary) 34%, transparent);
    }

    .btn.primary::after {
      content: "";
      position: absolute;
      inset: -10px -12px -8px;
      background: radial-gradient(closest-side, color-mix(in oklab, var(--primary) 35%, transparent), transparent 70%);
      filter: blur(16px);
      z-index: -1;
      border-radius: 22px;
      opacity: .7;
    }

    .btn.primary:hover {
      filter: brightness(.98);
      transform: translateY(-1px);
    }

    .btn.secondary {
      background: transparent;
      border: 2px solid var(--primary);
      color: var(--primary);
    }

    html[data-theme="dark"] .btn.secondary {
      color: #e2e8f0;
    }

    .btn.secondary:hover {
      background: rgba(34,197,94,.08);
      transform: translateY(-1px);
    }

    /* Footer links */
    .card-footer {
      text-align: center;
      margin-top: 24px;
      padding-top: 20px;
      border-top: 1px solid var(--border);
      color: var(--muted);
      font-size: 14px;
    }

    .card-footer a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
      transition: color .2s ease;
    }

    .card-footer a:hover {
      color: var(--primary-600);
    }

    /* Toast */
    #toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 9999;
    }

    .toast-item {
      background: var(--surface);
      color: var(--text);
      box-shadow: var(--shadow);
      border-radius: 12px;
      padding: 12px 16px;
      margin-top: 8px;
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 280px;
      animation: slideIn .3s ease-out;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateX(100px);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    .toast-item.success {
      border-left: 4px solid var(--primary);
    }

    .toast-item.error {
      border-left: 4px solid var(--danger);
    }

    /* Success Modal */
    .success-modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(2,6,23,.65);
      backdrop-filter: blur(6px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 10000;
    }

    html[data-theme="dark"] .success-modal-overlay {
      background: rgba(2,6,23,.75);
    }

    .success-modal {
      width: min(420px, 92vw);
      background: var(--surface);
      border-radius: 18px;
      border: 1px solid var(--border);
      padding: 28px 24px 22px;
      box-shadow: 0 24px 64px rgba(2,6,23,.55);
      text-align: center;
      color: var(--text);
      position: relative;
      overflow: hidden;
    }

    html[data-theme="dark"] .success-modal {
      background: rgba(15,23,42,.96);
      border-color: rgba(148,163,184,.35);
    }

    .success-modal-icon {
      width: 72px;
      height: 72px;
      border-radius: 999px;
      margin: 0 auto 14px;
      display: grid;
      place-items: center;
      background: radial-gradient(circle at 30% 0%, #bbf7d0, #22c55e);
      box-shadow: 0 16px 40px rgba(34,197,94,.55);
      color: #ecfdf3;
      font-size: 34px;
    }

    .success-modal-title {
      font-size: 20px;
      font-weight: 800;
      margin-bottom: 6px;
    }

    .success-modal-text {
      font-size: 14px;
      color: var(--muted);
      margin-bottom: 6px;
    }

    .success-modal-hint {
      font-size: 12px;
      color: var(--muted);
    }

    /* Responsive */
    @media (max-width: 600px) {
      body {
        padding: 20px;
      }

      .card {
        padding: 26px 22px 28px;
      }

      .form-actions {
        flex-direction: column;
      }

      .brand-header {
        top: 16px;
        left: 16px;
      }
    }
  </style>
</head>
<body>
  <div class="register-container">
    <!-- Brand Header - FIXED/STICKY sama persis seperti login.php -->
    <div class="brand-header">
      <div class="brand">
        <div class="logo">
          <img src="assets/logo-N4.svg" alt="Logo Sekaura" />
        </div>
        <div class="brand-name">SEKAURA</div>
      </div>
      <button id="themeToggle" class="theme-toggle" type="button" aria-label="Ganti tema">
        <i id="themeIcon" class="ri-sun-line"></i>
      </button>
    </div>

    <!-- Registration Card -->
    <div class="card">
      <div class="card-icon">
        <i class="ri-file-text-line"></i>
      </div>
      <h2>Daftar Sebagai Sekretaris</h2>
      <p class="card-subtitle">Lengkapi data di bawah untuk membuat akun baru</p>
      <?php if ($errorMsg): ?><div class="help-error"><?php echo htmlspecialchars($errorMsg); ?></div><?php endif; ?>

      <form id="registerForm" method="post" action="">
        <div class="form-group">
          <label class="form-label" for="nama">Nama Lengkap</label>
          <div class="field">
            <i class="ri-user-line"></i>
            <input 
              class="input" 
              type="text" 
              id="nama" 
              name="nama" 
              placeholder="Masukkan nama lengkap" 
              value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>" 
              required 
            />
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="username">Username</label>
          <div class="field">
            <i class="ri-at-line"></i>
            <input 
              class="input" 
              type="text" 
              id="username" 
              name="username" 
              placeholder="Pilih username unik" 
              value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
              required 
            />
          </div>
          <div class="help-text">Username akan digunakan untuk login</div>
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="field">
            <i class="ri-key-2-line"></i>
            <input 
              class="input" 
              type="password" 
              id="password" 
              name="password" 
              placeholder="Buat password yang kuat" 
              required 
            />
            <button class="reveal" type="button" aria-label="Tampilkan password" onclick="togglePassword('password', 'eyePassword')">
              <i id="eyePassword" class="ri-eye-off-line"></i>
            </button>
          </div>
          <div class="help-text">Minimal 6 karakter</div>
        </div>

        <div class="form-group">
          <label class="form-label" for="nama_kelas">
            Nama Kelas 
            <span class="optional">(opsional)</span>
          </label>
          <div class="field">
            <i class="ri-building-line"></i>
            <input 
              class="input" 
              type="text" 
              id="nama_kelas" 
              name="nama_kelas" 
              placeholder="Contoh: XII RPL 1" 
              value="<?php echo htmlspecialchars($_POST['nama_kelas'] ?? ''); ?>" 
            />
          </div>
          <div class="help-text">Isi jika Anda adalah sekretaris kelas tertentu</div>
        </div>

        <div class="form-actions">
          <button class="btn primary" type="submit">
            Daftar Sekarang
          </button>
          <button class="btn secondary" type="button" onclick="window.location.href='login.php'">
            Batal
          </button>
        </div>
      </form>

      <div class="card-footer">
        Sudah punya akun? <a href="login.php">Masuk di sini</a>
      </div>
    </div>
  </div>

  <div id="toast"></div>

  <div id="successModalOverlay" class="success-modal-overlay" aria-hidden="true">
    <div class="success-modal">
      <div class="success-modal-icon">
        <i class="ri-check-line"></i>
      </div>
      <div class="success-modal-title">Pendaftaran Berhasil</div>
      <div id="successModalMessage" class="success-modal-text">Pendaftaran berhasil. Silakan masuk menggunakan akun ini.</div>
      <div class="success-modal-hint">Mengalihkan ke halaman masuk...</div>
    </div>
  </div>

  <script>
    const THEME_KEY = 'theme';

    function applyTheme(t) {
      const root = document.documentElement;
      root.setAttribute('data-theme', t);
      try {
        localStorage.setItem(THEME_KEY, t);
        document.cookie = 'theme=' + t + ';path=/;max-age=' + (60*60*24*365);
      } catch(e) {}
      const icon = document.getElementById('themeIcon');
      if (icon) {
        icon.className = t === 'dark' ? 'ri-moon-line' : 'ri-sun-line';
      }
    }

    // Initialize theme
    (function() {
      const root = document.documentElement;
      let t = root.getAttribute('data-theme') || 'light';
      try {
        const saved = localStorage.getItem(THEME_KEY);
        if (saved === 'light' || saved === 'dark') {
          t = saved;
        }
      } catch(e) {}
      applyTheme(t);
    })();

    // Theme toggle
    const themeToggleBtn = document.getElementById('themeToggle');
    if (themeToggleBtn) {
      themeToggleBtn.addEventListener('click', function() {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
      });
    }

    // Toggle password visibility
    function togglePassword(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      if (!input || !icon) return;
      
      const type = input.type === 'password' ? 'text' : 'password';
      input.type = type;
      icon.className = type === 'password' ? 'ri-eye-off-line' : 'ri-eye-line';
    }

    // Form validation
    const form = document.getElementById('registerForm');
    if (form) {
      form.addEventListener('submit', function(e) {
        const nama = document.getElementById('nama').value.trim();
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        if (!nama || !username || !password) {
          e.preventDefault();
          showToast('Mohon lengkapi semua field yang wajib diisi', 'error');
          return;
        }
        if (password.length < 6) {
          e.preventDefault();
          showToast('Password minimal 6 karakter', 'error');
          document.getElementById('password').classList.add('is-error');
          return;
        }
      });
    }

    // Toast notification
    function showToast(message, type = 'success') {
      const toast = document.getElementById('toast');
      const toastItem = document.createElement('div');
      toastItem.className = `toast-item ${type}`;
      
      const icon = type === 'success' ? 'ri-check-line' : 'ri-error-warning-line';
      toastItem.innerHTML = `
        <i class="${icon}" style="font-size: 20px; color: ${type === 'success' ? 'var(--primary)' : 'var(--danger)'}"></i>
        <span>${message}</span>
      `;
      
      toast.appendChild(toastItem);
      
      setTimeout(() => {
        toastItem.style.animation = 'slideIn .3s ease-out reverse';
        setTimeout(() => toastItem.remove(), 300);
      }, 3000);
    }

    // Remove error state on input
    document.querySelectorAll('.input').forEach(input => {
      input.addEventListener('input', function() {
        this.classList.remove('is-error');
      });
    });

    // Success modal
    function openSuccessModal(message) {
      const overlay = document.getElementById('successModalOverlay');
      const messageEl = document.getElementById('successModalMessage');
      if (!overlay || !messageEl) return;

      if (message) {
        messageEl.textContent = message;
      }

      overlay.style.display = 'flex';

      setTimeout(function() {
        overlay.style.display = 'none';
        window.location.href = 'login.php';
      }, 2000);
    }

    <?php if ($successMsg): ?>
      openSuccessModal('<?php echo htmlspecialchars($successMsg, ENT_QUOTES); ?>');
    <?php endif; ?>
  </script>
</body>
</html>