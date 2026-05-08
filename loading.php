<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// If not logged in, go back to login
if (empty($_SESSION['user'])){ header('Location: login.php'); exit; }
?><!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sekaura</title>
  <link rel="icon" type="image/svg+xml" href="assets/logo-N4.svg" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <style>
    :root{ --primary:#22c55e; --accent:#16a34a; --text:#0b1220; --muted:#64748b; --bg:#ffffff; --surface:#f1f5f9; }
    html[data-theme="dark"]{ --text:#e2e8f0; --muted:#94a3b8; --bg:#020617; --surface:#020617; }
    *{ box-sizing:border-box; }
    body{ margin:0; min-height:100vh; display:grid; place-items:center; font-family:Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Apple Color Emoji","Segoe UI Emoji"; background: var(--bg); color: var(--text); }
    .wrap{ text-align:center; }
    .logo{ width:56px; height:56px; border-radius:14px; background: var(--surface); display:grid; place-items:center; margin:0 auto 16px; box-shadow: inset 0 0 0 2px rgba(148,163,184,.5); color: var(--accent); }
    .spinner{ width:54px; height:54px; border-radius:999px; border:5px solid rgba(148,163,184,.4); border-top-color: var(--primary); animation: spin 1s linear infinite; margin:18px auto; }
    @keyframes spin{ to{ transform: rotate(360deg); } }
    .title{ font-weight:800; font-size:20px; letter-spacing:.2px; }
    .sub{ color: var(--muted); margin-top:6px; font-weight:600; }
  </style>
  <script>
    const THEME_KEY = 'theme';
    function applyThemeLoading(t){
      const root = document.documentElement;
      root.setAttribute('data-theme', t);
      try{
        localStorage.setItem(THEME_KEY, t);
        document.cookie = 'theme='+t+';path=/;max-age='+(60*60*24*365);
      }catch(e){}
    }
    (function(){
      const root = document.documentElement;
      let t = root.getAttribute('data-theme')||'light';
      try{
        const saved = localStorage.getItem(THEME_KEY);
        if (saved === 'light' || saved === 'dark') { t = saved; }
        else{
          const m = document.cookie.match(/(?:^|; )theme=([^;]+)/);
          if (m && (m[1]==='light' || m[1]==='dark')){ t = m[1]; }
        }
      }catch(e){}
      applyThemeLoading(t);
    })();
    // small delay then go to beranda
    setTimeout(()=>{ window.location.replace('beranda.php'); }, 900);
  </script>
</head>
<body>
  <div class="wrap">
    <div class="logo"><i class="ri-check-line" style="font-size:28px"></i></div>
    <div class="title">Masuk berhasil</div>
    <div class="sub">Mengalihkan ke dashboard...</div>
    <div class="spinner" aria-hidden="true"></div>
  </div>
</body>
</html>
