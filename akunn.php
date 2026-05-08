<?php
// akun.php — Pengaturan akun (UI only)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

ob_start();
?>
<div class="page-title">
  <h1>Akun</h1>
  <div class="actions">
    <button class="btn primary" onclick="showToast('Perubahan disimpan (dummy)')">Simpan</button>
  </div>
</div>

<div class="card" style="margin-bottom:16px;">
  <div class="section-title">Profil</div>
  <div class="form-grid">
    <div>
      <label> Nama Lengkap
        <input class="input" value="Sekretaris OSIS" />
      </label>
      <label> Email
        <input class="input" type="email" value="sekretaris@sekolah.sch.id" />
      </label>
    </div>
    <div style="display:flex; gap:12px; align-items:center;">
      <div class="avatar-lg">SO</div>
      <div>
        <div class="muted">Upload Avatar (UI-only)</div>
        <input type="file" class="input" accept="image/*" onchange="showToast('Avatar selected (dummy)')" />
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:16px;">
  <div class="section-title">Keamanan</div>
  <div class="form-grid">
    <div>
      <label> Password Lama
        <input class="input" type="password" value="" placeholder="••••••" />
      </label>
      <label> Password Baru
        <input class="input" type="password" />
      </label>
      <label> Konfirmasi Password Baru
        <input class="input" type="password" />
      </label>
    </div>
    <div>
      <label> Two-Factor Authentication
        <div class="inline" style="margin-top:6px;">
          <input type="checkbox" id="tfa" />
          <span class="muted">Aktifkan 2FA (dummy)</span>
        </div>
      </label>
      <div style="margin-top:12px;">
        <button class="btn" onclick="showToast('Kode 2FA dikirim (dummy)')">Kirim Kode</button>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="section-title">Preferensi</div>
  <div class="form-grid">
    <div>
      <label> Bahasa
        <select class="select"><option>Indonesia</option><option>English</option></select>
      </label>
    </div>
    <div>
      <label> Notifikasi
        <div class="inline" style="margin-top:6px;">
          <input type="checkbox" checked /> Email
          <input type="checkbox" checked style="margin-left:12px;" /> Push
        </div>
      </label>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
render_page('Akun','akun',$content);
?>
