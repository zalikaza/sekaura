<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Redirect if already logged in
if (!empty($_SESSION['user'])) {
  $role = $_SESSION['user']['role'] ?? '';
  if ($role === 'walikelas') {
    header('Location: walikelas/beranda.php');
  } elseif ($role === 'piket') {
    header('Location: piket/gp_beranda.php');
  } else {
    header('Location: beranda.php');
  }
  exit;
}
// Handle login
$errorMsg = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  $u = trim($_POST['username'] ?? '');
  $p = trim($_POST['password'] ?? '');
  mysqli_report(MYSQLI_REPORT_OFF);
  $conn = @new mysqli('localhost','root','', 'absensi');
  if ($conn && !$conn->connect_errno) {
    $authenticated = false;

    // Cek sebagai Sekretaris (tabel user)
    if (!$authenticated && ($stmt = $conn->prepare('SELECT id_user,nama,username,password,nama_kelas FROM user WHERE username=? LIMIT 1'))) {
      $stmt->bind_param('s', $u);
      $stmt->execute();
      $res = $stmt->get_result();
      $row = $res ? $res->fetch_assoc() : null;
      if ($row && hash_equals((string)$row['password'], (string)$p)) {
        $_SESSION['user'] = [
          'id' => (int)$row['id_user'],
          'nama' => $row['nama'],
          'username' => $row['username'],
          'nama_kelas' => $row['nama_kelas'],
          'role' => 'sekretaris'
        ];
        $authenticated = true;
        header('Location: loading.php');
        $stmt->close();
        $conn->close();
        exit;
      }
      $stmt->close();
    }

    // Cek sebagai Wali Kelas (tabel walikelas)
    if (!$authenticated && ($stmt = $conn->prepare('SELECT id_walikelas,nama_walikelas,id_kelas,username,password FROM walikelas WHERE username=? LIMIT 1'))) {
      $stmt->bind_param('s', $u);
      $stmt->execute();
      $res = $stmt->get_result();
      $row = $res ? $res->fetch_assoc() : null;
      if ($row && hash_equals((string)$row['password'], (string)$p)) {
        $kelasLabel = '';
        $kelasId = (int)($row['id_kelas'] ?? 0);
        if ($kelasId > 0 && ($stK = $conn->prepare('SELECT kelas,jurusan FROM kelas WHERE id_kelas=? LIMIT 1'))) {
          $stK->bind_param('i', $kelasId);
          $stK->execute();
          $stKRes = $stK->get_result();
          if ($stKRes) {
            $kRow = $stKRes->fetch_assoc();
            $kNama = trim((string)($kRow['kelas'] ?? ''));
            $jNama = trim((string)($kRow['jurusan'] ?? ''));
            $kelasLabel = trim($kNama.' '.$jNama);
          }
          $stK->close();
        }
        $displayNama = 'Wali Kelas'.($kelasLabel !== '' ? (' '.$kelasLabel) : '');
        $_SESSION['user'] = [
          'id' => (int)$row['id_walikelas'],
          'nama' => $displayNama,
          'username' => $row['username'],
          'nama_kelas' => null,
          'role' => 'walikelas'
        ];
        $authenticated = true;
        header('Location: walikelas/beranda.php');
        $stmt->close();
        $conn->close();
        exit;
      }
      $stmt->close();
    }

    // Cek sebagai Guru Piket (tabel piket)
    if (!$authenticated && ($stmt = $conn->prepare('SELECT id_piket,username,password FROM piket WHERE username=? LIMIT 1'))) {
      $stmt->bind_param('s', $u);
      $stmt->execute();
      $res = $stmt->get_result();
      $row = $res ? $res->fetch_assoc() : null;
      if ($row && hash_equals((string)$row['password'], (string)$p)) {
        $_SESSION['user'] = [
          'id' => (int)$row['id_piket'],
          'nama' => 'Guru Piket',
          'username' => $row['username'],
          'nama_kelas' => null,
          'role' => 'piket'
        ];
        $authenticated = true;
        header('Location: piket/gp_beranda.php');
        $stmt->close();
        $conn->close();
        exit;
      }
      $stmt->close();
    }

    if (!$authenticated) {
      $errorMsg = 'Username atau password salah.';
    }

    $conn->close();
  } else {
    $errorMsg = 'Tidak dapat terhubung ke database.';
  }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sekaura</title>
  <link rel="icon" type="image/svg+xml" href="assets/logo-N4.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="css/sekre.css" />
  <style>
    /* Login-only palette bound to app theme */
    :root{ --login-accent: var(--accent); --login-primary: var(--primary); }
    html[data-theme="dark"] :root{ --login-accent: var(--accent); --login-primary: var(--primary); }
    body{ min-height:100vh; display:grid; place-items:center; grid-template-columns: 1fr; grid-template-rows: 1fr; grid-template-areas: none; padding:36px; background: linear-gradient(120deg, color-mix(in oklab, var(--login-accent) 80%, #0f172a 20%), color-mix(in oklab, var(--login-primary) 80%, #020617 20%)); background-size: 180% 180%; animation: bg-pan 14s ease-in-out infinite alternate; margin:0; overflow:hidden; }
    html[data-theme="dark"] body{ background: var(--bg); }
    /* Ambient blobs for page background */
    body::before{ content:""; position: fixed; right:-8%; bottom:8%; width:520px; height:520px; background: radial-gradient(ellipse at center, color-mix(in oklab, var(--accent) 22%, transparent), transparent 60%); filter: blur(86px); opacity:.46; pointer-events:none; z-index:0; animation: blob-pulse-1 16s ease-in-out infinite alternate; }
    body::after{ content:""; position: fixed; left:-12%; top:8%; width:420px; height:420px; background: radial-gradient(ellipse at center, color-mix(in oklab, var(--primary) 26%, transparent), transparent 60%); filter: blur(86px); opacity:.40; pointer-events:none; z-index:0; animation: blob-pulse-2 18s ease-in-out infinite alternate; }

    .auth{ width:min(1420px, 96vw); min-height: 640px; display:grid; grid-template-columns: 1.05fr 1.2fr; gap:0; align-items:stretch; position:relative; border-radius:0; overflow:visible; box-shadow:none; }
    .auth::before{ content:""; display:none; }
    html[data-theme="dark"] .auth::before{ display:none; }
    .auth > *{ position: relative; z-index:1; }

    .hero{ padding:28px 28px 32px; position:relative; overflow:hidden; display:flex; flex-direction:column; justify-content:center; border:none; background: transparent !important; }
    /* Subtle geometric pattern like reference */
    .hero::before{ content:""; position:absolute; inset:0; pointer-events:none; background:
      radial-gradient(140px 140px at 20% 28%, color-mix(in oklab, var(--accent) 22%, transparent), transparent 70%),
      radial-gradient(200px 200px at 85% 22%, color-mix(in oklab, var(--primary) 18%, transparent), transparent 70%),
      radial-gradient(180px 180px at 30% 78%, color-mix(in oklab, var(--accent) 16%, transparent), transparent 70%);
      opacity:.45;
    }
    .hero::after{ content:""; position:absolute; inset:auto -20% 0 -20%; height:38%; background: radial-gradient(closest-side, color-mix(in oklab, var(--accent) 26%, transparent), transparent 60%); filter: blur(40px); opacity:.50; pointer-events:none; }
    .hero .brand-left{ position:absolute; top:18px; left:18px; display:flex; align-items:center; gap:12px; padding:6px 10px; border-radius:999px; background: rgba(15,23,42,.18); backdrop-filter: blur(18px); }
    html[data-theme="dark"] .hero .brand-left{ background: rgba(15,23,42,.78); }
    .hero .brand-left .logo{ display:block; line-height:0; background:transparent; border-radius:0; box-shadow:none; }
    .hero .brand-left .logo img{ display:block; height:32px; width:auto; object-fit:contain; }
    .hero .brand-left .brand-name{ color:#fff; font-weight:800; letter-spacing:.5px; font-size:20px; text-transform:uppercase; }
    .hero .brand-left .theme-toggle{ margin-left:8px; width:28px; height:28px; border-radius:999px; border:none; display:grid; place-items:center; background: rgba(255,255,255,.14); color:#fff; cursor:pointer; padding:0; transition: background .2s ease, transform .2s ease, box-shadow .2s ease; }
    .hero .brand-left .theme-toggle i{ font-size:16px; }
    .hero .brand-left .theme-toggle:hover{ background: rgba(255,255,255,.24); transform: translateY(-1px); box-shadow: 0 6px 14px rgba(15,23,42,.35); }
    html[data-theme="dark"] .hero .brand-left .theme-toggle{ background: rgba(15,23,42,.9); }
    html[data-theme="dark"] .hero .brand-left .theme-toggle:hover{ background: rgba(15,23,42,1); }
    .hero-copy{ max-width: 520px; margin-top: 40px; }
    .hero .decor{ position:absolute; inset:0; pointer-events:none; z-index:0; overflow:hidden; }
    .hero .decor .ring{ position:absolute; border-radius:999px; border:2px solid rgba(255,255,255,.26); }
    html[data-theme="dark"] .hero .decor .ring{ border-color: rgba(255,255,255,.22); }
    .hero .decor .ring.r1{ width:190px; height:190px; top:18%; left:34%; animation: float-orbit-1 10s ease-in-out infinite alternate; }
    .hero .decor .ring.r2{ width:150px; height:150px; bottom:16%; right:16%; animation: float-orbit-2 12s ease-in-out infinite alternate; }
    .hero .decor .ring.r3{ width:280px; height:280px; top:-18%; right:-8%; border-width:1px; opacity:.40; animation: float-orbit-3 14s linear infinite alternate; }
    .hero .decor .ring.r4{ width:230px; height:230px; bottom:-24%; left:-6%; border-width:1px; opacity:.32; animation: float-orbit-4 16s linear infinite alternate; }
    .hero .decor .dot-grid{ position:absolute; width:240px; height:140px; bottom:10%; left:10%; background-image: radial-gradient(rgba(255,255,255,.65) 1px, transparent 1px); background-size: 12px 12px; opacity:.40; filter: saturate(90%); animation: drift-grid 18s linear infinite alternate; }
    html[data-theme="dark"] .hero .decor .ring{ border-color: rgba(255,255,255,.22); }
    html[data-theme="dark"] .hero .decor .dot-grid{ opacity:.28; }
    .hero h1{ margin:18px 0 8px; font-size:46px; line-height:1.1; letter-spacing:-.02em; }
    html[data-theme="dark"] .hero h1{ color:#fff; }
    html[data-theme="light"] .hero h1{ color:#fff; }
    .hero .tag{ position:relative; margin-bottom:34px; min-height:1.4em; overflow:hidden; }
    .hero .tag span{ position:absolute; left:0; top:0; right:0; opacity:0; transform: translateY(8px); transition: opacity .6s ease, transform .6s ease; }
    .hero .tag span.is-visible{ opacity:1; transform: translateY(0); }
    html[data-theme="dark"] .hero .tag{ color:#b6c2e2; }
    html[data-theme="light"] .hero .tag{ color: rgba(255,255,255,.85); }
    .features{ display:flex; flex-direction:column; gap:10px; margin-top:10px; }
    .pill{ display:flex; align-items:center; gap:10px; padding:12px 14px; border-radius:12px; transition: transform .15s ease, background .2s ease, box-shadow .2s ease; }
    /* Dark pill */
    html[data-theme="dark"] .pill{ color:#dbeafe; background: rgba(255,255,255,.05); border: 1px solid rgba(148,163,184,.16); box-shadow: inset 0 0 0 1px rgba(255,255,255,.02); }
    html[data-theme="dark"] .pill i{ color:#93c5fd; }
    html[data-theme="dark"] .pill:hover{ transform: translateY(-1px); background: rgba(255,255,255,.07); }
    /* Light pill (general) */
    html[data-theme="light"] .pill{ color: var(--text); background: rgba(2,6,23,.03); border:1px solid var(--border); box-shadow:none; }
    html[data-theme="light"] .pill i{ color: var(--accent); }
    html[data-theme="light"] .pill:hover{ background: rgba(2,6,23,.05); }
    /* Pills inside hero should be translucent white chips on both themes */
    .hero .pill{ color: rgba(255,255,255,.95); background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.24); }
    .hero .pill i{ color: #fff; }
    /* Form card overlays on the gradient background */
    .card{ position:relative; border-radius:18px; background: var(--surface); border:1px solid var(--border); box-shadow: 0 32px 80px rgba(2,6,23,.22); color: var(--text); padding:54px 52px; display:flex; flex-direction:column; justify-content:center; max-width: 640px; margin: 32px; }
    /* Soft divider between hero and form */
    .card::before{ content:""; position:absolute; left:-18px; top:32px; bottom:32px; width:16px; border-left:1px solid rgba(148,163,184,.35); filter: blur(6px); opacity:.55; }
    html[data-theme="dark"] .card::before{ border-left-color: rgba(255,255,255,.18); opacity:.35; }
    html[data-theme="dark"] .card{ background: rgba(15,23,42,.90); border:1px solid rgba(148,163,184,.30); backdrop-filter: blur(10px); color:#e2e8f0; box-shadow: 0 32px 80px rgba(0,0,0,.60); }
    .card .icon{ width:52px; height:52px; border-radius:14px; background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%); display:grid; place-items:center; font-size:24px; color:#fff; margin:0 auto 12px; }
    .card h2{ text-align:center; margin:0 0 14px; font-size:22px; font-weight:800; }
    .help-error{ color:#dc2626; font-size:12px; margin-top:6px; font-weight:600; }
    .is-error{ border-color:#fca5a5 !important; box-shadow: 0 0 0 3px rgba(239,68,68,.15) !important; }

    .field{ position:relative; margin:12px 0; }
    .field i{ position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#93a3b8; font-size:18px; }
    .field .reveal{ position:absolute; right:10px; top:50%; transform: translateY(-50%); background:transparent; border:none; color:#93a3b8; cursor:pointer; width:34px; height:34px; border-radius:8px; }
    .field input{ padding-left:42px; padding-right:42px; background:#fff; border:2px solid color-mix(in oklab, var(--login-primary) 26%, #ffffff 74%); transition: box-shadow .18s ease, border-color .18s ease, background .18s ease; }
    .field input:hover{ border-color: color-mix(in oklab, var(--login-primary) 46%, #ffffff 54%); box-shadow: 0 2px 10px rgba(2,6,23,.06); }
    .card .input{ padding-top:16px; padding-bottom:16px; font-size:16px; border-radius:14px; }
    html[data-theme="dark"] .field input{ background: rgba(255,255,255,.03); border-color: color-mix(in oklab, var(--login-primary) 38%, transparent); }
    .field input:focus{ border-color: var(--login-primary); box-shadow: 0 0 0 3px color-mix(in oklab, var(--login-primary) 28%, transparent); }

    .btn.grad{ position:relative; background: linear-gradient(135deg, var(--login-accent) 0%, var(--login-primary) 100%); color:#fff; border:none; box-shadow: 0 10px 28px color-mix(in oklab, var(--login-primary) 34%, transparent); }
    .btn.grad::after{ content:""; position:absolute; inset: -10px -12px -8px; background: radial-gradient(closest-side, color-mix(in oklab, var(--login-primary) 35%, transparent), transparent 70%); filter: blur(16px); z-index:-1; border-radius: 22px; opacity:.7; }
    .btn.grad:hover{ filter:brightness(.98); transform: translateY(-1px); }
    .btn.secondary{ background:transparent; border:2px solid var(--login-primary); color: var(--login-primary); }
    html[data-theme="dark"] .btn.secondary{ background: transparent; border:2px solid var(--login-primary); color:#e2e8f0; }
    .form-meta{ display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:4px; color: var(--muted); font-size:13px; }
    .form-actions{ display:flex; gap:14px; margin-top:18px; }
    .card .btn{ padding:13px 18px; border-radius:12px; font-weight:700; font-size:15px; }
    .form-meta a{ color: var(--accent); text-decoration:none; font-weight:600; }
    /* removed follow */

    .auth > *{ animation: l-fadeUp .28s ease-out both; }
    .auth > *:nth-child(2){ animation-delay:.04s; }
    @keyframes l-fadeUp{ from{ opacity:0; transform: translateY(6px); } to{ opacity:1; transform: none; } }

    @keyframes float-orbit-1{ from{ transform: translate3d(-18px, 0, 0); } to{ transform: translate3d(18px, -22px, 0); } }
    @keyframes float-orbit-2{ from{ transform: translate3d(16px, 0, 0); } to{ transform: translate3d(-24px, 20px, 0); } }
    @keyframes float-orbit-3{ from{ transform: translate3d(0,0,0) rotate(0deg); } to{ transform: translate3d(-20px, 12px,0) rotate(10deg); } }
    @keyframes float-orbit-4{ from{ transform: translate3d(0,0,0) rotate(0deg); } to{ transform: translate3d(18px,-12px,0) rotate(-10deg); } }
    @keyframes drift-grid{ from{ transform: translate3d(0,0,0); } to{ transform: translate3d(22px,-14px,0); } }
    @keyframes bg-pan{ from{ background-position:0% 50%; } to{ background-position:100% 50%; } }
    @keyframes blob-pulse-1{ from{ transform: translate3d(0,0,0) scale(1); } to{ transform: translate3d(-18px,-10px,0) scale(1.08); } }
    @keyframes blob-pulse-2{ from{ transform: translate3d(0,0,0) scale(1); } to{ transform: translate3d(18px,10px,0) scale(1.06); } }

    @media (max-width: 900px){
      body{ padding:20px; }
      .auth{ grid-template-columns: 1fr; width:100%; max-width: 540px; }
      .hero{ padding:18px 18px 24px; }
      .hero h1{ font-size:32px; }
      .hero .brand-left{ position:static; margin-bottom:16px; }
      .card{ margin: 12px 0 0; padding:26px 22px 28px; box-shadow: 0 18px 40px rgba(15,23,42,.40); }
      .card::before{ display:none; }
    }

    @media (max-width: 600px){
      body{ padding:16px; }
      .auth{ width:100%; min-height:auto; }
      .hero .decor .ring.r3,
      .hero .decor .ring.r4,
      .hero .decor .dot-grid{ opacity:.16; }
      .hero h1{ font-size:26px; }
      .hero-copy{ margin-top:18px; }
      .card{ margin-top:10px; border-radius:16px; }
    }

    .modal-overlay{ position:fixed; inset:0; background: rgba(2,6,23,.55); backdrop-filter: blur(4px); display:none; align-items:center; justify-content:center; z-index:9999; }
    .modal-overlay.is-open{ display:flex !important; }
    html[data-theme="dark"] .modal-overlay{ background: rgba(2,6,23,.65); }
    .role-modal{ width:min(520px,92vw); background: var(--surface); border:1px solid var(--border); border-radius:16px; padding:20px; box-shadow: 0 24px 64px rgba(2,6,23,.45); }
    html[data-theme="dark"] .role-modal{ background: rgba(15,23,42,.95); border-color: rgba(148,163,184,.30); }
    .role-modal-header{ display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; }
    .role-modal-title{ font-size:18px; font-weight:800; }
    .role-modal-close{ background:transparent; border:none; width:34px; height:34px; border-radius:8px; color: var(--muted); cursor:pointer; }
    .role-modal-actions{ display:grid; grid-template-columns: 1fr; gap:10px; margin-top:10px; }
    .role-modal .btn{ width:100%; padding:12px 16px; border-radius:12px; font-weight:700; }
  </style>
</head>
<body>
  <div class="auth">
    <section class="hero">
      <div class="brand-left"><div class="logo"><img src="assets/logo-N4.svg" alt="Logo" /></div><div class="brand-name">SEKAURA</div><button id="themeToggle" class="theme-toggle" type="button" aria-label="Ganti tema"><i id="themeIcon" class="ri-sun-line"></i></button></div>
      <div class="hero-copy">
        <h1>Kelola Absensi Lebih Mudah</h1>
        <div class="tag" id="heroTag">
          <span class="is-visible">Modern, Cepat, dan Akurat.</span>
          <span>Masuk untuk lanjut ke dashboard.</span>
        </div>
      </div>
      <div class="decor" aria-hidden="true">
        <span class="ring r1"></span>
        <span class="ring r2"></span>
        <span class="ring r3"></span>
        <span class="ring r4"></span>
        <span class="dot-grid"></span>
      </div>
    </section>

    <section class="card">
      <h2>Masuk</h2>
      <form method="post" action="">
        <div class="field">
          <i class="ri-user-line"></i>
          <input class="input <?php echo $errorMsg? 'is-error':''; ?>" type="text" name="username" placeholder="Username" autocomplete="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" />
        </div>
        <div class="field">
          <i class="ri-key-2-line"></i>
          <input id="pwd" class="input <?php echo $errorMsg? 'is-error':''; ?>" type="password" name="password" placeholder="Password" autocomplete="current-password" />
          <button class="reveal" type="button" aria-label="Tampilkan sandi" onclick="togglePwd()"><i id="eye" class="ri-eye-off-line"></i></button>
          <?php if ($errorMsg): ?><div class="help-error"><?php echo htmlspecialchars($errorMsg); ?></div><?php endif; ?>
        </div>
        <div class="form-meta">
          <label class="inline" style="gap:6px"><input type="checkbox" /> Ingat saya</label>
          <a href="#" onclick="event.preventDefault()">Lupa sandi?</a>
        </div>
        <div class="form-actions">
          <button class="btn grad" type="submit">Masuk</button>
          <button id="openRegister" class="btn secondary" type="button" onclick="(function(m){ if(m){ m.classList.add('is-open'); m.style.display='flex'; m.setAttribute('aria-hidden','false'); } })(document.getElementById('roleModal'))">Daftar</button>
        </div>
      </form>
    </section>
  </div>

  <div id="roleModal" class="modal-overlay" aria-hidden="true">
    <div class="role-modal" role="dialog" aria-modal="true" aria-labelledby="roleTitle">
      <div class="role-modal-header">
        <div id="roleTitle" class="role-modal-title">Daftar sebagai</div>
        <button type="button" class="role-modal-close" id="closeRoleModal" aria-label="Tutup"><i class="ri-close-line"></i></button>
      </div>
      <div class="role-modal-actions">
        <button type="button" class="btn grad" id="btnSekretaris">Sekretaris</button>
        <button type="button" class="btn secondary" id="btnWaliKelas">Wali Kelas</button>
        <button type="button" class="btn secondary" id="btnGuruPiket">Guru Piket</button>
      </div>
    </div>
  </div>

  <div id="toast"></div>
  <script>
    const THEME_KEY = 'theme';
    function applyTheme(t){
      const root = document.documentElement;
      root.setAttribute('data-theme', t);
      try{
        localStorage.setItem(THEME_KEY, t);
        document.cookie = 'theme='+t+';path=/;max-age='+(60*60*24*365);
      }catch(e){}
      const icon = document.getElementById('themeIcon');
      if (icon){ icon.className = t === 'dark' ? 'ri-moon-line' : 'ri-sun-line'; }
    }

    (function(){
      const root = document.documentElement;
      let t = root.getAttribute('data-theme')||'light';
      try{
        const saved = localStorage.getItem(THEME_KEY);
        if (saved === 'light' || saved === 'dark') { t = saved; }
      }catch(e){}
      applyTheme(t);
    })();

    const themeToggleBtn = document.getElementById('themeToggle');
    if (themeToggleBtn){
      themeToggleBtn.addEventListener('click', function(){
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
      });
    }
    function togglePwd(){
      const i = document.getElementById('pwd');
      const e = document.getElementById('eye');
      if (!i || !e) return;
      const next = i.type==='password'?'text':'password';
      i.type = next; e.className = next==='password' ? 'ri-eye-off-line' : 'ri-eye-line';
    }

    (function(){
      const container = document.getElementById('heroTag');
      if (!container) return;
      const items = Array.from(container.querySelectorAll('span'));
      if (items.length < 2) return;
      let index = 0;
      items.forEach((el, i) => { el.classList.toggle('is-visible', i === 0); });
      setInterval(() => {
        const current = items[index];
        const nextIndex = (index + 1) % items.length;
        const next = items[nextIndex];
        current.classList.remove('is-visible');
        next.classList.add('is-visible');
        index = nextIndex;
      }, 5000);
    })();

    function openRoleModal(){
      const m = document.getElementById('roleModal');
      if (!m) return;
      m.classList.add('is-open');
      m.style.display = 'flex';
      m.setAttribute('aria-hidden','false');
    }
    function closeRoleModal(){
      const m = document.getElementById('roleModal');
      if (!m) return;
      m.classList.remove('is-open');
      m.style.display = 'none';
      m.setAttribute('aria-hidden','true');
    }
    (function(){
      const openBtn = document.getElementById('openRegister');
      const closeBtn = document.getElementById('closeRoleModal');
      const modal = document.getElementById('roleModal');
      if (openBtn) openBtn.addEventListener('click', openRoleModal);
      if (closeBtn) closeBtn.addEventListener('click', closeRoleModal);
      if (modal) modal.addEventListener('click', function(e){ if (e.target === modal) closeRoleModal(); });
      const s = document.getElementById('btnSekretaris');
      const w = document.getElementById('btnWaliKelas');
      const g = document.getElementById('btnGuruPiket');
      if (s) s.addEventListener('click', function(){ window.location.href = 'daftar-sekretaris.php'; });
      if (w) w.addEventListener('click', function(){ window.location.href = 'daftar-walikelas.php'; });
      if (g) g.addEventListener('click', function(){ window.location.href = 'daftar-piket.php'; });
    })();
    // ESC to close modal
    document.addEventListener('keydown', function(ev){ if(ev.key === 'Escape'){ closeRoleModal(); } });
  </script>
</body>
</html>
