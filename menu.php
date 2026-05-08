<?php
// menu.php — Shared layout (sidebar + topbar) and UI helpers. Use render_page($title,$active,$content)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Auth guard
if (empty($_SESSION['user'])){
  header('Location: login.php');
  exit;
}

function render_page($title, $active, $content) {
  $theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
  ?><!DOCTYPE html>
<html lang="id" data-theme="<?php echo htmlspecialchars($theme); ?>">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo htmlspecialchars($title ? ($title.' · ') : ''); ?>Sekaura</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="css/sekre.css?v=<?php echo @filemtime(__DIR__.'/css/sekre.css'); ?>" />
  <link rel="icon" type="image/svg+xml" href="assets/logo-N4.svg" />
  <style>
    /* Submenu (Rekap) tidy to match .item look */
    .sidebar .menu .submenu-group { margin: 2px 0; }
    .sidebar .menu .submenu-toggle { background: transparent; border: 0 !important; outline: none; cursor: pointer; text-decoration: none; width: 100%; display: flex; align-items: center; border-radius: 10px; }
    .sidebar .menu .submenu-toggle:focus { outline: none; box-shadow: none; }
    .sidebar .menu .submenu-toggle:focus-visible { outline: none; box-shadow: none; }
    .sidebar .menu .submenu { display: none; }
    .sidebar .menu .submenu.open { display: block; }
    .sidebar .menu .submenu .item { padding-left: 44px; border:0 !important; box-shadow:none !important; }
    .sidebar .menu .submenu-toggle .ri-arrow-down-s-line { margin-left: auto; transition: transform .2s ease; }
    .sidebar .menu .submenu-toggle.open .ri-arrow-down-s-line { transform: rotate(180deg); }
    /* Ensure hover is uniform */
    .sidebar .menu .submenu-toggle:hover { background: rgba(2,6,23,.04); }
    html[data-theme="dark"] .sidebar .menu .submenu-toggle:hover{ background: rgba(255,255,255,.04); }
    /* Remove ugly focus outline on sidebar anchors */
    .sidebar .menu .item:focus, .sidebar .menu .item:focus-visible { outline:none !important; box-shadow:none !important; }
    /* Fallback quick styles for notification UI to avoid cache issues */
    .topbar .notif-btn{ position:relative; width:44px; height:44px; }
    .topbar .notif-btn .notif-count{ position:absolute; right:6px; top:4px; min-width:18px; height:18px; padding:0 5px; border-radius:999px; background:#22c55e; color:#fff; font-size:11px; font-weight:800; display:flex; align-items:center; justify-content:center; box-shadow: 0 0 0 4px rgba(34,197,94,.28); opacity:.95; transform: translate(20%, -20%); }
    /* Warna ikon notifikasi berdasarkan sumber */
    .notif-panel .notif-item .icon.notif-src-piket{ background:rgba(249,115,22,.18); color:#ea580c; }
    .notif-panel .notif-item .icon.notif-src-walikelas{ background:rgba(59,130,246,.18); color:#2563eb; }
    .topbar .notif-btn .notif-count.hidden{ display:none; }
    /* Logout confirm & loading */
    .overlay-load{ position: fixed; inset:0; background: rgba(255,255,255,.8); display:none; align-items:center; justify-content:center; z-index: 9999; }
    .overlay-load.show{ display:flex; }
    .overlay-load .spinner{ width:56px; height:56px; border-radius:999px; border:6px solid #e2e8f0; border-top-color:#22c55e; animation: lspin 1s linear infinite; }
    @keyframes lspin{ to{ transform: rotate(360deg); } }
    .notif-panel{ position: fixed; top:58px; right:16px; width:360px; max-width:calc(100% - 28px); background: var(--surface); border:1px solid var(--border); border-radius:14px; box-shadow: 0 12px 30px rgba(2,6,23,.18); display:none; z-index:40; overflow:hidden; }
    .notif-panel.open{ display:block; }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="brand">
      <img src="assets/logo-N4.svg" alt="Logo" />
      <span>SEKAURA</span>
      <button id="collapseBtn" class="ghost icon-btn" title="Sembunyikan/Perluas sidebar"><i class="ri-arrow-left-right-line"></i></button>
    </div>
    <div class="profile">
      <div class="avatar lg"><img src="pp/ppsekre.png" alt="Profile" /></div>
      <div class="meta">
        <div class="row">
          <h3><?php echo htmlspecialchars($_SESSION['user']['nama'] ?? ''); ?></h3>
        </div>
        <div class="sub">Kelas <?php echo htmlspecialchars($_SESSION['user']['nama_kelas'] ?? ''); ?></div>
      </div>
    </div>
    <nav class="menu">
      <a class="item <?php echo $active==='beranda'?'active':''; ?>" href="beranda.php"><span class="icon"><i class="ri-home-5-line"></i></span><span>Beranda</span></a>
      <a class="item <?php echo $active==='kelas'?'active':''; ?>" href="kelas.php"><span class="icon"><i class="ri-book-2-line"></i></span><span>Kelas</span></a>
      <a class="item <?php echo $active==='kalender'?'active':''; ?>" href="kalender.php"><span class="icon"><i class="ri-calendar-line"></i></span><span>Kalender</span></a>
      <div class="submenu-group">
        <a href="#" class="item submenu-toggle <?php echo ($active==='rekap-agenda'||$active==='rekap-excel')?'active open':''; ?>">
          <span class="icon"><i class="ri-archive-2-line"></i></span><span>Rekap</span><i class="ri-arrow-down-s-line"></i>
        </a>
        <div class="submenu <?php echo ($active==='rekap-agenda'||$active==='rekap-excel')?'open':''; ?>">
          <a class="item <?php echo $active==='rekap-agenda'?'active':''; ?>" href="agenda.php"><span class="icon"><i class="ri-calendar-todo-line"></i></span><span>Agenda</span></a>
          <a class="item <?php echo $active==='rekap-excel'?'active':''; ?>" href="excel1.php"><span class="icon"><i class="ri-file-excel-2-line"></i></span><span>Excel</span></a>
        </div>
      </div>
      <a class="item <?php echo $active==='obrolan'?'active':''; ?>" href="obrolan.php"><span class="icon"><i class="ri-message-3-line"></i></span><span>Obrolan</span></a>
      <a class="item <?php echo $active==='akun'?'active':''; ?>" href="akun.php"><span class="icon"><i class="ri-settings-3-line"></i></span><span>Pengaturan</span></a>
    </nav>
    <div class="sidebar-footer">
      <a href="#" id="logoutBtn" class="item logout" title="Keluar" onclick="openModal('logoutConfirm'); return false;">
        <span class="icon"><i class="ri-logout-box-r-line"></i></span><span>Logout</span>
      </a>
    </div>
  </aside>

  <header class="topbar">
    <button id="menuBtn" class="icon-btn only-mobile" title="Menu"><i class="ri-menu-line"></i></button>
    <div class="spacer"></div>
    <button id="notifBtn" class="ghost icon-btn notif-btn" title="Notifikasi" type="button">
      <i class="ri-notification-3-line"></i>
      <span class="notif-count hidden">0</span>
    </button>
    <button id="themeToggle" class="ghost icon-btn" title="Ubah tema"><i id="themeIcon" class="ri-moon-line"></i></button>
    <!-- avatar dihilangkan sesuai permintaan -->
  </header>

  <main class="content">
    <?php echo $content; ?>
  </main>

  <!-- Modal Konfirmasi Logout -->
  <div class="modal" id="logoutConfirm">
    <div class="modal-content" style="max-width:420px">
      <div class="modal-header">
        <h3>Konfirmasi Logout</h3>
        <button class="ghost" onclick="closeModal('logoutConfirm')" title="Tutup"><i class="ri-close-line"></i></button>
      </div>
      <div style="padding: 10px 2px; color: var(--muted)">Anda yakin ingin keluar dari sesi ini?</div>
      <div class="modal-actions">
        <button type="button" class="btn" onclick="closeModal('logoutConfirm')">Batal</button>
        <button type="button" class="btn primary" onclick="confirmLogout()">Keluar</button>
      </div>
    </div>
  </div>

  <div class="overlay-load" id="logoutLoading"><div class="spinner" aria-hidden="true"></div></div>

  <div id="toast"></div>

  <!-- Panel Notifikasi -->
  <div class="notif-panel" id="notifPanel" role="menu" aria-labelledby="notifBtn">
    <div class="notif-head">Notifikasi</div>
    <div class="notif-list" id="notifList"></div>
    <div class="notif-foot">
      <button type="button" class="btn weak sm" id="markAllRead">Tandai sudah dibaca</button>
    </div>
  </div>

  <script>
    // Theme toggle with cookie + localStorage fallback
    (function(){
      const root = document.documentElement;
      const btn = document.getElementById('themeToggle');
      const icon = document.getElementById('themeIcon');
      function setTheme(t){
        root.setAttribute('data-theme', t);
        try { localStorage.setItem('theme', t); } catch(e){}
        document.cookie = 'theme='+t+';path=/;max-age='+(60*60*24*365);
        if (icon){ icon.className = (t==='dark') ? 'ri-sun-line' : 'ri-moon-line'; }
      }
      const saved = (function(){
        try { return localStorage.getItem('theme'); } catch(e){ return null; }
      })();
      if (saved && saved !== root.getAttribute('data-theme')) setTheme(saved); else { setTheme(root.getAttribute('data-theme')||'light'); }
      if (btn) btn.addEventListener('click',()=>{
        const cur = root.getAttribute('data-theme')==='dark'?'light':'dark';
        setTheme(cur);
        showToast('Tema: '+cur);
      });
    })();

    // Notifikasi: load dari API, toggle panel & mark as read
    (function(){
      const btn = document.getElementById('notifBtn');
      const panel = document.getElementById('notifPanel');
      const listEl = document.getElementById('notifList');
      const mark = document.getElementById('markAllRead');
      const API = 'api_notifikasi.php';

      function close(){ panel && panel.classList.remove('open'); }

      function renderItems(items){
        if (!listEl) return;
        listEl.innerHTML = '';
        if (!items || !items.length){
          const empty = document.createElement('div');
          empty.style.padding = '10px 12px';
          empty.style.color = 'var(--muted)';
          empty.textContent = 'Belum ada notifikasi.';
          listEl.appendChild(empty);
          updateBadge(0);
          return;
        }
        items.forEach(it => {
          const a = document.createElement('a');
          a.className = 'notif-item' + (it.dibaca ? '' : ' unread');
          a.href = it.url_tujuan || '#';
          a.dataset.id = it.id_notifikasi;
          const icon = document.createElement('span');
          let src = '';
          if (it.judul && typeof it.judul === 'string'){
            if (it.judul.indexOf('Guru Piket:') === 0) src = 'piket';
            else if (it.judul.indexOf('Wali Kelas:') === 0) src = 'walikelas';
          }
          if (src === 'piket'){
            icon.className = 'icon notif-src-piket';
            icon.innerHTML = '<i class="ri-megaphone-line"></i>';
          } else if (src === 'walikelas'){
            icon.className = 'icon notif-src-walikelas';
            icon.innerHTML = '<i class="ri-user-star-line"></i>';
          } else {
            icon.className = 'icon chat';
            icon.innerHTML = '<i class="ri-notification-3-line"></i>';
          }
          const meta = document.createElement('div');
          meta.className = 'meta';
          const title = document.createElement('div');
          title.className = 'title';
          title.textContent = it.judul || '';
          const sub = document.createElement('div');
          sub.className = 'sub';
          const timeLabel = it.waktu_label ? (' · ' + it.waktu_label) : '';
          sub.textContent = (it.konten || '') + timeLabel;
          meta.appendChild(title);
          meta.appendChild(sub);
          a.appendChild(icon);
          a.appendChild(meta);
          if (!it.dibaca){
            const dot = document.createElement('span');
            dot.className = 'dot';
            dot.setAttribute('aria-hidden','true');
            a.appendChild(dot);
          }
          listEl.appendChild(a);
        });
      }

      function updateBadge(n){
        if (!btn) return;
        const el = btn.querySelector('.notif-count');
        if (!el) return;
        el.textContent = String(n);
        el.classList.toggle('hidden', n <= 0);
      }

      function loadNotif(){
        fetch(API).then(r => r.json()).then(j => {
          if (!j || !j.success){ updateBadge(0); return; }
          renderItems(j.items || []);
          updateBadge(j.unread || 0);
        }).catch(()=>{ updateBadge(0); });
      }

      if (btn){
        btn.addEventListener('click', (e)=>{
          e.stopPropagation();
          if (!panel) return;
          const willOpen = !panel.classList.contains('open');
          panel.classList.toggle('open');
          if (willOpen) loadNotif();
        });
      }

      document.addEventListener('click', (e)=>{
        if (!e.target.closest('#notifPanel') && !e.target.closest('#notifBtn')) close();
      });

      if (mark){
        mark.addEventListener('click', ()=>{
          fetch(API + '?mode=mark_all', {method:'POST'}).then(()=>{
            if (listEl){
              listEl.querySelectorAll('.notif-item.unread').forEach(i=>i.classList.remove('unread'));
            }
            updateBadge(0);
            showToast('Semua notifikasi dibaca');
          }).catch(()=>{});
        });
      }

      if (panel && listEl){
        panel.addEventListener('click', (e)=>{
          const item = e.target.closest('.notif-item');
          if (!item) return;
          const id = item.dataset.id ? parseInt(item.dataset.id,10) : 0;
          if (id){
            fetch(API + '?mode=mark_one', {
              method:'POST',
              headers:{'Content-Type':'application/json'},
              body: JSON.stringify({id:id})
            }).catch(()=>{});
          }
        });
      }

      // initial load for badge on first paint
      updateBadge(0);
      loadNotif();
    })();

    // Sidebar mobile + collapse (with persistence) + hover-to-peek
    (function(){
      const body = document.body;
      const menuBtn = document.getElementById('menuBtn');
      const collapse = document.getElementById('collapseBtn');
      const brandLogo = document.querySelector('.brand img');

      const isDesktop = () => window.innerWidth > 1024;

      // helpers to store/read state
      const getLS = (k)=>{ try{ return localStorage.getItem(k); } catch(e){ return null; } };
      const setLS = (k,v)=>{ try{ localStorage.setItem(k,v); } catch(e){} document.cookie = k+'='+v+';path=/;max-age='+(60*60*24*365); };

      // apply saved collapsed state on initial load only for desktop
      const savedCollapsed = getLS('sidebarCollapsed') || (document.cookie.match(/(?:^|; )sidebarCollapsed=([^;]+)/)?.[1]||'0');
      if (savedCollapsed==='1' && isDesktop()) body.classList.add('collapse-sidebar');

      // Toggle sidebar visibility on mobile
      if (menuBtn) {
        menuBtn.addEventListener('click', ()=>{
          body.classList.toggle('show-sidebar');
        });
      }

      // Collapse button: on desktop => collapse, on mobile => close sidebar
      if (collapse) collapse.addEventListener('click', ()=>{
        if (!isDesktop()){
          body.classList.remove('show-sidebar');
          return;
        }
        const willCollapse = !body.classList.contains('collapse-sidebar');
        body.classList.toggle('collapse-sidebar', willCollapse);
        setLS('sidebarCollapsed', willCollapse ? '1' : '0');
      });

      // Clicking brand logo opens sidebar if collapsed
      if (brandLogo){
        brandLogo.addEventListener('click', ()=>{
          if (body.classList.contains('collapse-sidebar')){
            body.classList.remove('collapse-sidebar');
            setLS('sidebarCollapsed','0');
          }
        });
      }

      // Hover to open when collapsed
      const sidebar = document.querySelector('.sidebar');
      if (sidebar){
        let hoverOpened = false;
        sidebar.addEventListener('mouseenter', ()=>{
          if (body.classList.contains('collapse-sidebar')){
            hoverOpened = true;
            body.classList.remove('collapse-sidebar');
          }
        });
        sidebar.addEventListener('mouseleave', ()=>{
          // If user originally had it collapsed, restore collapse (desktop only)
          const isSavedCollapsed = (getLS('sidebarCollapsed') || (document.cookie.match(/(?:^|; )sidebarCollapsed=([^;]+)/)?.[1]||'0')) === '1';
          if (hoverOpened && isSavedCollapsed && isDesktop()){
            body.classList.add('collapse-sidebar');
          }
          hoverOpened = false;
        });

        // If user clicks any link while opened by hover, keep it open persistently
        sidebar.addEventListener('click', (e)=>{
          const target = e.target.closest('.menu .item, .submenu-toggle, .sidebar-footer .item');
          if (!target) return;
          const isSavedCollapsed = (getLS('sidebarCollapsed') || (document.cookie.match(/(?:^|; )sidebarCollapsed=([^;]+)/)?.[1]||'0')) === '1';
          if (hoverOpened && isSavedCollapsed && isDesktop()){
            // persist open state for next page
            setLS('sidebarCollapsed','0');
          }
        });
      }

      // Click outside sidebar closes it on mobile
      document.addEventListener('click', (e)=>{
        if (!body.classList.contains('show-sidebar')) return;
        if (e.target.closest('.sidebar') || e.target.closest('#menuBtn')) return;
        body.classList.remove('show-sidebar');
      });
    })();

    // Submenu toggle (REKAP)
    (function(){
      const toggles = document.querySelectorAll('.submenu-toggle');
      toggles.forEach(btn=>{
        btn.addEventListener('click', (e)=>{
          e.preventDefault();
          const pane = btn.nextElementSibling;
          if (!pane) return;
          const shown = pane.classList.contains('open');
          pane.classList.toggle('open', !shown);
          btn.classList.toggle('open', !shown);
        });
      });
    })();

    // Modal helpers
    function openModal(id){ document.getElementById(id)?.classList.add('show'); }
    function closeModal(id){ document.getElementById(id)?.classList.remove('show'); }
    function confirmLogout(){
      closeModal('logoutConfirm');
      const o = document.getElementById('logoutLoading');
      if (o) o.classList.add('show');
      setTimeout(()=>{ window.location.href = 'logout.php'; }, 600);
    }

    // Toast helper
    function showToast(msg){
      const t = document.getElementById('toast');
      const el = document.createElement('div');
      el.className='toast-item'; el.textContent=msg;
      t.appendChild(el);
      setTimeout(()=>{ el.classList.add('hide'); setTimeout(()=>el.remove(), 300); }, 1800);
    }

    // Simple filter utility: data-filter-target="#list" applies input#filter to children
    document.addEventListener('input', (e)=>{
      if (e.target.matches('[data-filter]')){
        const q = e.target.value.toLowerCase();
        const target = document.querySelector(e.target.getAttribute('data-filter'));
        if (!target) return;
        [...target.children].forEach(ch=>{
          const text = ch.textContent.toLowerCase();
          ch.style.display = text.includes(q)?'':'none';
        });
      }
    });
  </script>
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="js/charts.js?v=<?php echo @filemtime(__DIR__.'/js/charts.js'); ?>"></script>
</body>
</html>
<?php }
?>
