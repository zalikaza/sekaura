<?php
// akun.php — Pengaturan (Sekretaris) — redesigned to match Wali
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

ob_start();
?>
<div class="page-title">
  <h1>Pengaturan</h1>
  <div class="actions">
    <button class="btn primary" type="button" onclick="submitProfileForm()">Simpan</button>
  </div>
  
</div>

<div class="card" style="margin-bottom:16px;">
  <div class="section-title">Profil</div>
  <form id="profileForm" onsubmit="return false;">
    <div class="profile-grid">
      <div class="profile-left">
        <div class="avatar-wrap">
          <div class="avatar-ring">
            <div id="avatarPreview" class="avatar-lg" style="background-image:url('pp/ppsekre.png'); background-size:cover; background-position:center;"></div>
          </div>
          <button type="button" class="icon-btn edit-ava" onclick="document.getElementById('avatarInput').click()" title="Ganti Avatar"><i class="ri-pencil-fill"></i></button>
        </div>
        <input id="avatarInput" type="file" class="input file-hidden" accept="image/*" onchange="onAvatarSelected(this)" />
      </div>
      <div>
        <div class="grid-2 fields-wide">
          <label> Nama
            <div class="field with-icon"><i class="fi ri-user-3-line"></i>
              <input id="fNama" name="nama" class="input" value="<?php echo htmlspecialchars($_SESSION['user']['nama'] ?? 'Sekretaris'); ?>" />
            </div>
          </label>
          <label class="with-action"> Username <a href="#" class="link-action" onclick="openModal('modalUsername');return false;">Ganti Username</a>
            <div class="field with-icon"><i class="fi ri-at-line"></i>
              <input id="fUsername" class="input" value="<?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?>" disabled />
            </div>
          </label>
          <label> Kelas
            <div class="field with-icon"><i class="fi ri-book-2-line"></i>
              <input id="fKelas" name="nama_kelas" class="input" value="<?php echo htmlspecialchars($_SESSION['user']['nama_kelas'] ?? ''); ?>" />
            </div>
          </label>
          <label class="with-action"> Password <a href="#" class="link-action" onclick="openModal('modalPassword');return false;">Ganti Password</a>
            <div class="field with-icon input-wrap"><i class="fi ri-lock-2-line"></i>
              <input id="pw" class="input" type="password" value="<?php echo isset($_SESSION['user']['password'])?'******':''; ?>" disabled />
            </div>
          </label>
        </div>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <div class="section-title">Tampilan</div>
  <div class="pref-grid pref-4">
    <div class="pref-item align-left">
      <div class="label">Mode Tema</div>
      <div class="select.custom-wrapper">
        <select id="prefTheme" class="select custom sm">
          <option value="light">Mode Terang</option>
          <option value="dark">Mode Gelap</option>
        </select>
        <span class="caret"><i class="ri-arrow-down-s-line"></i></span>
      </div>
    </div>
    <div class="pref-item align-center">
      <div class="label">Tampilan</div>
      <div class="select.custom-wrapper">
        <select id="prefDesktop" class="select custom sm">
          <option>Desktop</option>
          <option>Mobile</option>
        </select>
        <span class="caret"><i class="ri-arrow-down-s-line"></i></span>
      </div>
    </div>
    <div class="pref-item align-right">
      <div class="label">Bahasa</div>
      <div class="select.custom-wrapper">
        <select id="prefLang" class="select custom sm">
          <option value="id">Bahasa Indonesia</option>
        </select>
        <span class="caret"><i class="ri-arrow-down-s-line"></i></span>
      </div>
    </div>
    <div class="pref-item align-right">
      <div class="label">Versi</div>
      <div class="select.custom-wrapper is-static">
        <div class="select custom sm static-pill">1.0.0</div>
      </div>
    </div>
  </div>
</div>

<div style="margin-top:16px;">
  <button type="button" class="btn danger block" style="text-align:center;" onclick="openModal('logoutConfirm')">Logout</button>
</div>

<style>
  .section-title::after{ display:none; }
  .avatar-lg{ width:96px; height:96px; border-radius:999px; background: #e2e8f0; display:grid; place-items:center; color:#fff; font-weight:800; font-size:28px; }
  .profile-grid{ display:grid; grid-template-columns: 240px 1fr; gap:18px; align-items:center; max-width: 980px; margin: 0 auto; padding: 0 6px; }
  @media (max-width: 920px){ .profile-grid{ grid-template-columns: 1fr; } }
  .avatar-wrap{ position:relative; width:112px; height:112px; }
  .avatar-ring{ position:absolute; inset:0; display:grid; place-items:center; border-radius:999px; box-shadow: inset 0 0 0 5px rgba(34,197,94,.25), 0 8px 22px rgba(2,6,23,.12); }
  .edit-ava{ position:absolute; right:-6px; bottom:-6px; width:34px; height:34px; border-radius:999px; background: var(--surface); box-shadow: var(--shadow); }
  .file-hidden{ position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0; }
  .field.with-icon{ position:relative; }
  .field.with-icon .fi{ position:absolute; left:10px; top:50%; transform: translateY(-50%); color: var(--muted); font-size:18px; }
  .field.with-icon .input{ padding-left:36px; }
  .grid-2{ display:grid; grid-template-columns: 1fr 1fr; gap:14px; }
  .fields-wide label .input{ width: 100%; }
  .fields-wide label{ max-width: 620px; }
  @media (max-width: 840px){ .grid-2{ grid-template-columns: 1fr; } }
  .input-wrap{ position:relative; }
  .pref-grid{ display:grid; grid-template-columns: 1fr 1fr 1fr; gap:18px; align-items:end; }
  .pref-grid.pref-4{ grid-template-columns: 1fr 1fr 1fr 1fr; }
  @media (max-width: 840px){ .pref-grid{ grid-template-columns: 1fr; } }
  .pref-item{ background: transparent; border:0; border-radius:0; padding:0; width: auto; }
  html[data-theme="dark"] .pref-item{ background: transparent; }
  .pref-item .label{ font-weight:700; margin-bottom:6px; opacity:.9; }
  .pref-item + .pref-item{ margin-left:0; }
  .pref-item.align-left{ justify-self: start; }
  .pref-item.align-center{ justify-self: center; }
  .pref-item.align-right{ justify-self: end; }
  .select.custom-wrapper{ position:relative; display:block; width:100%; margin-top:8px; }
  .select.custom.sm{ min-width: 0; width:100%; height: 40px; line-height: 24px; padding: 8px 34px 8px 12px; border:1px solid var(--border); background: var(--surface); background-image: none !important; border-radius:10px; appearance:none; -webkit-appearance:none; -moz-appearance:none; color: var(--text); }
  select.select.custom.sm::-ms-expand{ display:none; }
  .select.custom-wrapper .caret{ position:absolute; right:10px; top:50%; transform:translateY(-50%); color: var(--muted); pointer-events:none; line-height:1; }
  .select.custom-wrapper.with-icon{ position:relative; }
  .select.custom-wrapper.with-icon .theme-ico{ position:absolute; left:12px; top:calc(50% + 8px); transform:translateY(-50%); color: var(--muted); font-size:16px; pointer-events:none; }
  .select.custom-wrapper.with-icon select{ padding-left:32px; }
  .select.custom-wrapper.is-static .static-pill{ display:inline-flex; align-items:center; justify-content:flex-start; background: var(--surface-2, var(--surface)); border: 1px solid var(--border); border-radius: 10px; padding: 8px 12px; height:40px; color: var(--muted); width:100%; margin-top:8px; }
  .with-action{ display:block; }
  .with-action .link-action{ float:right; font-size:12px; color: #16a34a; font-weight:700; text-decoration:none; }
  .with-action .link-action:hover{ text-decoration:none; opacity:.9; }
</style>
<script>
  (function(){
    const pw = document.getElementById('pw');
    const tog = document.getElementById('pwToggle');
    const ico = document.getElementById('pwIcon');
    if (tog && pw && ico){
      tog.addEventListener('click', ()=>{ const isPw = pw.getAttribute('type')==='password'; pw.setAttribute('type', isPw?'text':'password'); ico.className = isPw?'ri-eye-off-line':'ri-eye-line'; });
    }
  })();
  (function(){
    const root = document.documentElement;
    function setTheme(t){ root.setAttribute('data-theme', t); try{ localStorage.setItem('theme', t);}catch(e){} document.cookie='theme='+t+';path=/;max-age='+(60*60*24*365); }
    const sel = document.getElementById('prefTheme');
    if (sel){
      const cur = (function(){ try{return localStorage.getItem('theme')||root.getAttribute('data-theme')||'light';}catch(e){return root.getAttribute('data-theme')||'light';} })();
      sel.value = cur==='dark'?'dark':'light';
      updateThemeIcon();
      sel.addEventListener('change', ()=>{ setTheme(sel.value); showToast('Tema: '+(sel.value==='dark'?'Gelap':'Terang')); });
    }
    const desk = document.getElementById('prefDesktop');
    if (desk){ desk.addEventListener('change', ()=>{ showToast('Mode tampilan: '+desk.value+' (visual)'); }); }
  })();
  function updateThemeIcon(){
    const sel = document.getElementById('prefTheme');
    const ico = document.getElementById('themeIcon');
    if (!sel || !ico) return;
    ico.className = sel.value==='dark' ? 'ri-moon-line theme-ico' : 'ri-sun-line theme-ico';
  }
  function submitProfileForm(){
    // UI-only submit for now
    const form = document.getElementById('profileForm');
    if (!form) return;
    showToast('Perubahan disimpan (UI)');
  }
  function onAvatarSelected(input){
    const file = input.files && input.files[0];
    const nameEl = document.getElementById('avatarFileName');
    if (nameEl){ nameEl.textContent = file ? file.name : ''; }
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e){
      const prev = document.getElementById('avatarPreview');
      if (prev){ prev.style.backgroundImage = 'url(' + e.target.result + ')'; prev.style.backgroundSize='cover'; prev.style.backgroundPosition='center'; prev.textContent=''; }
    };
    reader.readAsDataURL(file);
  }
</script>
<!-- Modal: Ganti Username -->
<div class="modal" id="modalUsername">
  <div class="modal-content" style="max-width:460px;">
    <div class="modal-header">
      <h3>Ganti Username</h3>
      <button class="ghost" onclick="closeModal('modalUsername')"><i class="ri-close-line"></i></button>
    </div>
    <div class="modal-body" style="display:grid; gap:10px;">
      <label> Password Lama
        <div class="field with-icon"><i class="fi ri-lock-2-line"></i>
          <input type="password" class="input" placeholder="••••••" />
        </div>
      </label>
      <label> Username Baru
        <div class="field with-icon"><i class="fi ri-at-line"></i>
          <input type="text" class="input" placeholder="username" />
        </div>
      </label>
      <div style="display:flex; gap:8px; justify-content:flex-end;">
        <button class="btn" type="button" onclick="closeModal('modalUsername')">Batal</button>
        <button class="btn primary" type="button" onclick="showToast('Username diubah (UI)'); closeModal('modalUsername')">Simpan</button>
      </div>
    </div>
  </div>
  
</div>
<!-- Modal: Ganti Password -->
<div class="modal" id="modalPassword">
  <div class="modal-content" style="max-width:460px;">
    <div class="modal-header">
      <h3>Ganti Password</h3>
      <button class="ghost" onclick="closeModal('modalPassword')"><i class="ri-close-line"></i></button>
    </div>
    <div class="modal-body" style="display:grid; gap:10px;">
      <label> Password Lama
        <div class="field with-icon"><i class="fi ri-lock-2-line"></i>
          <input type="password" class="input" placeholder="••••••" />
        </div>
      </label>
      <label> Password Baru
        <div class="field with-icon"><i class="fi ri-lock-password-line"></i>
          <input type="password" class="input" placeholder="••••••" />
        </div>
      </label>
      <div style="display:flex; gap:8px; justify-content:flex-end;">
        <button class="btn" type="button" onclick="closeModal('modalPassword')">Batal</button>
        <button class="btn primary" type="button" onclick="showToast('Password diubah (UI)'); closeModal('modalPassword')">Simpan</button>
      </div>
    </div>
  </div>
  
</div>
<?php
$content = ob_get_clean();
render_page('Pengaturan','akun',$content);
?>
