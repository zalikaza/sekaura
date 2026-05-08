<?php
// obrolan.php — UI chat sederhana (dummy, tanpa backend)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

// Simple API to increment unread via AJAX
if (($_GET['api'] ?? '') === 'unread'){
  $id = $_GET['id'] ?? '';
  if ($id !== ''){
    if (!isset($_SESSION['chat_unread'])) $_SESSION['chat_unread'] = [];
    $cnt = ((int)($_SESSION['chat_unread'][$id] ?? 0)) + 1;
    $_SESSION['chat_unread'][$id] = $cnt;
    header('Content-Type: application/json');
    echo json_encode(['ok'=>true,'count'=>$cnt]);
    exit;
  }
  header('Content-Type: application/json'); echo json_encode(['ok'=>false]); exit;
}

$contact = $_GET['c'] ?? 'walikelas';
$contacts = $_SESSION['chat_contacts'];
$threads = $_SESSION['chat_threads'];
$messages = $threads[$contact] ?? [];
$active = null; foreach($contacts as $c){ if($c['id']===$contact){ $active=$c; break; } }
$groupMembers = $_SESSION['chat_group_members'][$contact] ?? null;
// unread map
if (!isset($_SESSION['chat_unread'])) $_SESSION['chat_unread'] = [];
// mark opened contact as read
$_SESSION['chat_unread'][$contact] = 0;

function chat_pp_for($id, $pp){
  if ($id === 'walikelas') return 'pp/ppwalikelas.png';
  if ($id === 'gurupiket') return 'pp/ppgurupiket.png';
  return $pp;
}

ob_start();
?>
<div class="page-title">
  <h1>Obrolan</h1>
  <div class="actions"></div>
 </div>

<div class="chat-wrapper">
  <aside class="chat-contacts">
    <div class="contacts-head">
      <div class="section-title">Kontak</div>
      <button id="addContactBtn" class="ghost icon-btn add-btn" title="Tambah kontak baru" type="button"><i class="ri-add-line"></i></button>
    </div>
    <div class="contacts-tools">
      <i class="ri-search-line"></i>
      <input class="input sm" placeholder="Cari kontak…" data-filter="#contactList" />
    </div>
    <div id="contactList" class="list">
      <?php foreach($contacts as $c): $unread = (int)($_SESSION['chat_unread'][$c['id']] ?? 0); $th=$threads[$c['id']]??[]; $idx=count($th)-1; $last=$idx>=0?$th[$idx]:null; $lt= $last['time']??''; $ltxt=$last['text']??$c['badge']; ?>
        <a class="list-item <?php echo $c['id']===$contact?'active':''; ?> <?php echo $unread>0?'unread':''; ?>" href="?c=<?php echo $c['id']; ?>" data-id="<?php echo htmlspecialchars($c['id']); ?>">
          <div class="av sm">
            <?php $pp = chat_pp_for($c['id'] ?? '', $c['pp'] ?? ''); if (!empty($pp)): ?>
              <img src="<?php echo htmlspecialchars($pp); ?>" alt="PP" />
            <?php else: ?>
              <span><?php echo strtoupper(substr($c['nama'],0,1)); ?></span>
            <?php endif; ?>
          </div>
          <div class="flex1">
            <div class="row1">
              <div class="title ellipsis"><?php echo htmlspecialchars($c['nama']); ?></div>
              <div class="time"><?php echo htmlspecialchars($lt); ?></div>
            </div>
            <div class="preview ellipsis"><?php echo htmlspecialchars($ltxt); ?></div>
          </div>
          <?php if ($unread>0): ?><span class="unread-badge"><?php echo $unread; ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <section class="chat-thread">
    <div class="thread-head" id="threadHead" title="Klik untuk membuka panel info">
      <div class="th-left">
        <?php $ap = chat_pp_for($active['id'] ?? '', $active['pp'] ?? ''); if (!empty($ap)): ?>
          <img class="th-pp" src="<?php echo htmlspecialchars($ap); ?>" alt="PP" />
        <?php else: ?>
          <div class="th-pp ph"><?php echo strtoupper(substr($active['nama']??'?',0,1)); ?></div>
        <?php endif; ?>
        <div class="th-meta">
          <div class="th-name"><?php echo htmlspecialchars($active['nama'] ?? $contact); ?></div>
          <div class="th-sub muted">Terakhir aktif • <?php echo htmlspecialchars($messages ? ($messages[count($messages)-1]['time'] ?? '') : '—'); ?></div>
        </div>
      </div>
      <div class="th-actions">
        <button class="icon-btn" title="Info"><i class="ri-information-line"></i></button>
      </div>
    </div>
    <div id="msgs" class="chat-messages">
      <?php if (empty($messages)): ?>
        <div id="emptyChat" class="empty-chat">
          <div class="icon"><i class="ri-message-3-line"></i></div>
          <div class="title">Belum ada pesan</div>
          <div class="sub muted">Mulai percakapan dengan menulis pesan di bawah.</div>
        </div>
      <?php endif; ?>
      <?php foreach($messages as $msg): ?>
        <div class="msg <?php echo $msg['from']==='Saya'?'right':'left'; ?>">
          <div style="font-weight:700; margin-bottom:4px; opacity:.7;">
            <?php echo htmlspecialchars($msg['from']); ?></div>
          <div><?php echo htmlspecialchars($msg['text']); ?></div>
          <div class="muted" style="font-size:11px; margin-top:4px;">
            <?php echo htmlspecialchars($msg['time']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="chat-input bar with-emoji">
      <button class="icon-btn" id="emojiBtn" title="Emoji"><i class="ri-emotion-line"></i></button>
      <input id="txt" class="input" placeholder="Tulis pesan…" />
      <button class="btn primary" id="sendBtn"><i class="ri-send-plane-2-line" style="margin-right:6px;"></i>Kirim</button>
      <div id="emojiPicker" class="emoji-picker" aria-hidden="true"></div>
    </div>
  </section>

  <aside class="chat-side" id="chatSide" aria-hidden="false">
    <div class="side-head">
      <div class="side-title">Info Kontak</div>
      <button class="ghost icon-btn" id="closeSideBtn" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <?php if ($groupMembers): ?>
      <div class="group-card">
        <div class="gc-head">
          <?php $gp = chat_pp_for($active['id'] ?? '', $active['pp'] ?? ''); if (!empty($gp)): ?>
            <img src="<?php echo htmlspecialchars($gp); ?>" alt="PP" />
          <?php else: ?>
            <div class="ava-ph lg"><?php echo strtoupper(substr($active['nama']??'G',0,1)); ?></div>
          <?php endif; ?>
          <div class="gc-name"><?php echo htmlspecialchars($active['nama'] ?? 'Grup'); ?></div>
          <div class="gc-sub muted"><?php echo count($groupMembers); ?> anggota</div>
        </div>
        <div class="gc-members">
          <?php foreach($groupMembers as $m): ?>
            <div class="gm-item">
              <div class="gm-ava"><?php echo strtoupper(substr($m['nama'],0,1)); ?></div>
              <div class="gm-info">
                <div class="gm-name"><?php echo htmlspecialchars($m['nama']); ?></div>
                <div class="gm-role muted"><?php echo htmlspecialchars($m['role']); ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="gc-actions">
          <button class="btn line block" type="button" onclick="showToast('Keluar grup (dummy)')">
            <i class="ri-logout-box-r-line" style="margin-right:6px;"></i>Keluar Grup
          </button>
        </div>
      </div>
    <?php else: ?>
      <div class="contact-card">
        <div class="cc-profile">
          <?php $cp = chat_pp_for($active['id'] ?? '', $active['pp'] ?? ''); if (!empty($cp)): ?>
            <img src="<?php echo htmlspecialchars($cp); ?>" alt="PP" />
          <?php else: ?>
            <div class="ava-ph lg"><?php echo strtoupper(substr($active['nama']??'?',0,1)); ?></div>
          <?php endif; ?>
          <div class="cc-name"><?php echo htmlspecialchars($active['nama'] ?? 'Kontak'); ?></div>
          <?php if (!empty($active['telp'])): ?>
            <div class="cc-telp"><?php echo htmlspecialchars($active['telp']); ?></div>
            <a class="btn primary block" target="_blank" href="https://wa.me/<?php echo preg_replace('/[^0-9]/','',$active['telp']); ?>?text=<?php echo urlencode('Halo, ini Sekretaris kelas.'); ?>">Hubungi Via WhatsApp</a>
          <?php else: ?>
            <div class="cc-telp muted">Nomor tidak tersedia</div>
            <button class="btn weak block" disabled>Hubungi Via WhatsApp</button>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </aside>
</div>

<script>
  const input = document.getElementById('txt');
  const msgs = document.getElementById('msgs');
  function sendMsg(){
    const v = input.value.trim(); if(!v) return; input.value='';
    const empty = document.getElementById('emptyChat'); if (empty) empty.remove();
    const wrap = document.createElement('div'); wrap.className='msg right';
    wrap.innerHTML = `<div style="font-weight:700; margin-bottom:4px; opacity:.7;">Saya</div><div>${v}</div><div class="muted" style="font-size:11px; margin-top:4px;">${new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</div>`;
    msgs.appendChild(wrap); msgs.scrollTop = msgs.scrollHeight; showToast('Pesan terkirim (dummy)');
    // Simulate incoming unread on a random other contact after a short delay
    setTimeout(simulateIncomingUnread, 900);
  }
  document.getElementById('sendBtn').addEventListener('click', sendMsg);
  input.addEventListener('keydown', (e)=>{ if(e.key==='Enter'){ e.preventDefault(); sendMsg(); }});
  msgs.scrollTop = msgs.scrollHeight;

  function simulateIncomingUnread(){
    const items = Array.from(document.querySelectorAll('.chat-contacts .list .list-item'));
    const active = document.querySelector('.chat-contacts .list .list-item.active');
    const candidates = items.filter(el=> el!==active);
    if (candidates.length===0) return;
    const target = candidates[Math.floor(Math.random()*candidates.length)];
    const id = target.getAttribute('data-id');
    if (!id) return;
    fetch('?api=unread&id='+encodeURIComponent(id))
      .then(r=>r.json()).then(data=>{
        if (!data || !data.ok) return;
        let badge = target.querySelector('.unread-badge');
        if (!badge){ badge = document.createElement('span'); badge.className='unread-badge'; target.appendChild(badge); }
        badge.textContent = data.count;
        const name = target.querySelector('.title')?.textContent?.trim()||'Kontak';
        showToast('Pesan baru dari '+name+' (dummy)');
      }).catch(()=>{});
  }
  // Add contact (dummy)
  document.getElementById('addContactBtn')?.addEventListener('click', ()=>{
    showToast('Form tambah kontak (dummy)');
  });
  // Toggle sidebar kanan (overlay)
  const wrapper = document.querySelector('.chat-wrapper');
  const chatSide = document.getElementById('chatSide');
  const closeSideBtn = document.getElementById('closeSideBtn');
  const threadHead = document.getElementById('threadHead');
  function openSide(){ wrapper.classList.add('side-open'); chatSide?.setAttribute('aria-hidden','false'); }
  function closeSide(){ wrapper.classList.remove('side-open'); chatSide?.setAttribute('aria-hidden','true'); }
  closeSideBtn?.addEventListener('click', (e)=>{ e.stopPropagation(); closeSide(); });
  threadHead?.addEventListener('click', ()=>{ openSide(); });
  // auto state: close on narrow, open on wide
  function syncInitial(){ if (window.innerWidth < 1060) { closeSide(); } else { openSide(); } }
  window.addEventListener('resize', syncInitial);
  syncInitial();

  // Emoji picker (theme-aware)
  const emojiBtn = document.getElementById('emojiBtn');
  const emojiPicker = document.getElementById('emojiPicker');
  const EMOJIS = ['😀','😁','😂','🤣','😊','😍','😘','👍','🙏','🎉','✨','🤝','🤗','😎','🤩','😴'];
  function renderEmojiPicker(){
    if (!emojiPicker || emojiPicker.dataset.rendered) return;
    emojiPicker.dataset.rendered = '1';
    const wrap = document.createElement('div');
    wrap.className = 'emoji-grid';
    EMOJIS.forEach(e=>{
      const b = document.createElement('button');
      b.type='button'; b.className='emoji-item'; b.textContent=e;
      b.addEventListener('click', ()=>{ insertAtCaret(input, e+' '); hideEmoji(); });
      wrap.appendChild(b);
    });
    emojiPicker.appendChild(wrap);
  }
  function showEmoji(){ renderEmojiPicker(); emojiPicker?.setAttribute('aria-hidden','false'); }
  function hideEmoji(){ emojiPicker?.setAttribute('aria-hidden','true'); }
  function toggleEmoji(){ if(emojiPicker?.getAttribute('aria-hidden')==='true'){ showEmoji(); } else { hideEmoji(); } }
  function insertAtCaret(el, text){ const [start,end] = [el.selectionStart||0, el.selectionEnd||0]; const v = el.value||''; el.value = v.slice(0,start)+text+v.slice(end); const pos = start + text.length; el.focus(); try{ el.setSelectionRange(pos,pos); }catch(_){} }
  emojiBtn?.addEventListener('click', (e)=>{ e.preventDefault(); toggleEmoji(); });
  document.addEventListener('click', (e)=>{ if(emojiPicker && !emojiPicker.contains(e.target) && e.target!==emojiBtn){ hideEmoji(); } });
</script>
<style>
  /* Layout & visual overhaul */
  .chat-wrapper{ position:relative; display:grid; grid-template-columns: 280px 1fr; gap: var(--gap); align-items:stretch; padding-right:332px; }
  .chat-contacts, .chat-thread, .chat-side{ background: var(--surface); border-radius: var(--card-radius); box-shadow: var(--shadow); }
  .chat-contacts{ padding:12px; }
  .chat-thread{ display:flex; flex-direction:column; overflow:hidden; }
  /* Right panel as overlay from the right */
  .chat-side{ position:absolute; right:0; top:0; width:320px; max-width:calc(100% - 12px); height:100%; padding:12px; border:1px solid var(--border); transform: translateX(0%); opacity:1; transition: transform .25s ease, opacity .25s ease; display:flex; flex-direction:column; overflow:hidden; }
  .chat-wrapper:not(.side-open){ padding-right:0; }
  .chat-wrapper:not(.side-open) .chat-side{ transform: translateX(110%); opacity:0; pointer-events:none; }
  .side-head{ display:flex; align-items:center; justify-content:space-between; margin:-12px -12px 12px; padding:12px; border-bottom:1px solid var(--border); border-top-left-radius: var(--card-radius); border-top-right-radius: var(--card-radius); background: linear-gradient(180deg, rgba(2,6,23,.02), transparent); }
  .side-title{ font-weight:800; }
  /* Contact list polish + unread state */
  .contacts-head{ display:flex; align-items:center; justify-content:space-between; padding:6px 8px 0; }
  .contacts-head .add-btn{ width:32px; height:32px; border-radius:10px; }
  .contacts-tools{ display:flex; align-items:center; gap:8px; padding:8px; margin:8px 8px 6px; border-radius:10px; border:1px solid var(--border); background: rgba(2,6,23,.02); }
  html[data-theme="dark"] .contacts-tools{ background: rgba(255,255,255,.03); }
  .contacts-tools i{ color: var(--muted); }
  .contacts-tools .input.sm{ flex:1; background: transparent; border:0; box-shadow:none; }
  .list .list-item{ position:relative; border-radius:12px; padding:8px; display:flex; gap:10px; align-items:stretch; border:1px solid transparent; }
  .list .list-item .av.sm{ width:32px; height:32px; border-radius:999px; overflow:hidden; display:grid; place-items:center; background: rgba(2,6,23,.06); font-weight:800; color: var(--muted); }
  html[data-theme="dark"] .list .list-item .av.sm{ background: rgba(255,255,255,.06); }
  .list .list-item .av.sm img{ width:100%; height:100%; object-fit:cover; display:block; }
  .list .list-item .av.sm span{ line-height:1; }
  .list .list-item:hover{ background: rgba(2,6,23,.04); }
  html[data-theme="dark"] .list .list-item:hover{ background: rgba(255,255,255,.04); }
  .list .list-item.unread .title{ font-weight:800; }
  .list .list-item.unread .preview{ color: inherit; font-weight:600; }
  .list .list-item.active{ background: linear-gradient(0deg, rgba(34,197,94,.10), rgba(34,197,94,.10)); border-color: rgba(34,197,94,.28); }
  .list .list-item.active::before{ content:''; position:absolute; left:-1px; top:8px; bottom:8px; width:4px; border-radius:6px; background:#22c55e; box-shadow: 0 0 0 4px rgba(34,197,94,.15); }
  .chat-side .contact-card{ display:flex; flex-direction:column; gap:8px; }
  .chat-side .cc-profile{ display:flex; flex-direction:column; align-items:center; gap:8px; }
  .chat-side .cc-profile img{ width:92px; height:92px; border-radius:999px; object-fit:cover; box-shadow: var(--shadow); }
  .ava-ph.lg{ width:92px; height:92px; border-radius:999px; display:grid; place-items:center; background: rgba(2,6,23,.06); font-weight:800; font-size:28px; color: var(--muted); }
  .chat-side .cc-name{ font-weight:800; font-size:18px; }
  .chat-side .cc-telp{ color: var(--muted); }
  .btn.block{ width:100%; }
  .btn.weak{ background: rgba(2,6,23,.04); border:1px solid rgba(148,163,184,.35); color: var(--muted); }
  html[data-theme="dark"] .ava-ph.lg{ background: rgba(255,255,255,.06); }
  /* Adjust spacing and WA button width/centering */
  .chat-side .contact-card{ margin-top: 36px; }
  .chat-side .contact-card .btn.block{ width: 66%; margin: 8px auto 0; display:flex; justify-content:center; padding:8px 12px; font-size:14px; text-decoration: none; }
  .list .list-item .flex1{ flex:1; min-width:0; }
  .list .list-item .row1{ display:flex; align-items:center; gap:8px; }
  .list .list-item .time{ margin-left:auto; font-size:11px; color: var(--muted); }
  .list .list-item .preview{ color: var(--muted); font-size:12px; margin-top:2px; }
  .ellipsis{ white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .unread-badge{ background: var(--primary); color:#fff; border-radius:999px; min-width:22px; height:22px; display:inline-flex; align-items:center; justify-content:center; padding:0 8px; font-weight:800; font-size:12px; box-shadow: 0 0 0 4px rgba(34,197,94,.25); }
  /* Thread head */
  .thread-head{ display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-bottom:1px solid var(--border); cursor:pointer; background: linear-gradient(180deg, rgba(2,6,23,.02), transparent); }
  .th-left{ display:flex; align-items:center; gap:10px; }
  .th-pp{ width:36px; height:36px; border-radius:999px; object-fit:cover; }
  .th-pp.ph{ display:grid; place-items:center; background: rgba(2,6,23,.06); color: var(--muted); font-weight:800; }
  html[data-theme="dark"] .th-pp.ph{ background: rgba(255,255,255,.06); }
  .th-name{ font-weight:800; }
  .th-sub{ font-size:12px; }
  .th-actions .icon-btn{ width:36px; height:36px; border-radius:10px; background: transparent; border:1px solid var(--border); color: var(--muted); box-shadow:none; }
  .th-actions .icon-btn:hover{ background: rgba(2,6,23,.06); }
  html[data-theme="dark"] .th-actions .icon-btn:hover{ background: rgba(255,255,255,.06); }
  .th-actions .icon-btn:focus, .th-actions .icon-btn:active{ outline:none; box-shadow: 0 0 0 3px rgba(34,197,94,.18); }
  /* Message bubbles */
  .chat-messages{ padding:16px; display:flex; flex-direction:column; gap:10px; height: 420px; overflow:auto; }
  .msg{ max-width:70%; padding:10px 12px; border-radius:14px; }
  .msg.left{ background: rgba(2,6,23,.06); border: 1px solid rgba(148,163,184,.22); align-self:flex-start; }
  .msg.right{ background: linear-gradient(0deg, rgba(34,197,94,.16), rgba(34,197,94,.16)); border: 1px solid rgba(34,197,94,.28); align-self:flex-end; }
  html[data-theme="dark"] .msg.left{ background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.16); box-shadow: inset 0 0 0 1px rgba(255,255,255,.06); }
  /* Input bar */
  .chat-input.bar{ display:flex; gap:8px; padding:10px 12px; border-top:1px solid var(--border); align-items:center; }
  /* Group panel */
  .group-card{ display:flex; flex-direction:column; gap:12px; flex:1; min-height:0; margin-top:0; }
  .gc-head{ display:flex; flex-direction:column; align-items:center; gap:8px; margin-top:0; }
  .gc-head img{ width:92px; height:92px; border-radius:999px; object-fit:cover; box-shadow: var(--shadow); }
  .gc-name{ font-weight:800; font-size:18px; }
  .gc-members{ display:flex; flex-direction:column; gap:8px; flex:1; min-height:0; overflow:auto; padding-right:4px; }
  .gm-item{ display:grid; grid-template-columns: 36px 1fr auto; align-items:center; gap:10px; padding:6px 8px; border-radius:10px; background: rgba(2,6,23,.03); }
  html[data-theme="dark"] .gm-item{ background: rgba(255,255,255,.04); }
  .gm-ava{ width:36px; height:36px; border-radius:999px; display:grid; place-items:center; background:#e2e8f0; color:#0f172a; font-weight:800; }
  html[data-theme="dark"] .gm-ava{ background:#334155; color:#e2e8f0; }
  .btn.sm{ padding:6px 10px; border-radius:8px; font-size:12px; }
  /* Group panel tweaks */
  .gc-actions{ margin-top:12px; }
  .gc-actions .btn.block{ width:100%; }
  .btn.line{ background: transparent; border:1px solid var(--border); color: var(--muted); box-shadow:none; }
  .btn.line:hover{ background: rgba(2,6,23,.04); }
  html[data-theme="dark"] .btn.line:hover{ background: rgba(255,255,255,.06); }
  /* Emoji Picker */
  .chat-input.with-emoji{ position: relative; }
  /* Place picker right above input bar, aligned to emoji button */
  .emoji-picker{ position:absolute; bottom: calc(100% + 8px); left: 6px; width:280px; background: var(--surface); border:1px solid var(--border); border-radius:12px; box-shadow: 0 12px 30px rgba(2,6,23,.18); padding:8px; z-index: 30; }
  .emoji-picker::after{ content:''; position:absolute; left:14px; bottom:-6px; width:10px; height:10px; background: var(--surface); border-left:1px solid var(--border); border-bottom:1px solid var(--border); transform: rotate(45deg); box-shadow: 2px 2px 0 rgba(0,0,0,0.02); }
  .emoji-picker[aria-hidden="true"]{ display:none; }
  .emoji-grid{ display:grid; grid-template-columns: repeat(7, 1fr); gap:6px; }
  .emoji-item{ width:28px; height:28px; border-radius:8px; background: transparent; border:0; line-height:1; font-size:18px; cursor:pointer; }
  .emoji-item:hover{ background: rgba(2,6,23,.06); }
  html[data-theme="dark"] .emoji-item:hover{ background: rgba(255,255,255,.06); }
  #emojiBtn{ color: var(--muted); }
  @media (max-width: 1060px){
    .chat-wrapper{ grid-template-columns: 1fr; padding-right:0; }
    .chat-messages{ height: 380px; }
  }
</style>
<?php
$content = ob_get_clean();
render_page('Obrolan','obrolan',$content);
?>
