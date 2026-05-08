<?php
// obrolan.php — 1-on-1 Chat Functional Implementation
require_once __DIR__.'/menu.php';
require_once __DIR__.'/config.local.php';

// Auth check
if (!isset($_SESSION['user'])) {
  header('Location: login.php');
  exit;
}

$login_user = $_SESSION['user'];
// Normalisasi ID chat: khusus sekretaris, gunakan prefix 'user' agar konsisten dengan contact_role_id
$chat_role_for_id = ($login_user['role'] === 'sekretaris') ? 'user' : $login_user['role'];
$login_role_id = $chat_role_for_id . '-' . $login_user['id'];

ob_start();
?>
<div class="page-title">
  <h1>Obrolan</h1>
  <div class="actions"></div>
</div>

<div class="chat-wrapper">
  <!-- Left Panel: Contact List -->
  <aside class="chat-contacts">
    <div class="contacts-head">
      <div class="section-title">Kontak</div>
      <button id="addContactBtn" class="ghost icon-btn add-btn" title="Tambah kontak baru" type="button"><i class="ri-add-line"></i></button>
    </div>
    <div class="contacts-tools">
      <i class="ri-search-line"></i>
      <input class="input sm" id="searchInput" placeholder="Cari kontak…" data-filter="#contactList" />
    </div>
    <div id="contactList" class="list">
      <div class="empty-state">
        <i class="ri-inbox-line"></i>
        <p>Tidak ada kontak</p>
      </div>
    </div>
  </aside>

  <!-- Right Panel: Message Thread -->
  <section class="chat-thread">
    <div class="thread-head" id="threadHead">
      <div class="th-left">
        <div class="th-pp ph" id="threadPP">?</div>
        <div class="th-meta">
          <div class="th-name" id="threadName">Pilih Kontak</div>
          <div class="th-sub muted" id="threadSub">—</div>
        </div>
      </div>
      <div class="th-actions">
        <button class="icon-btn" id="infoBtn" title="Info"><i class="ri-information-line"></i></button>
      </div>
    </div>
    <div id="msgs" class="chat-messages">
      <div id="emptyChat" class="empty-chat">
        <div class="icon"><i class="ri-message-3-line"></i></div>
        <div class="title">Belum ada percakapan</div>
        <div class="sub muted">Pilih kontak dari daftar di sebelah kiri</div>
      </div>
    </div>
    <form class="chat-input bar with-emoji" id="chatForm">
      <button class="icon-btn" id="emojiBtn" title="Emoji" type="button"><i class="ri-emotion-line"></i></button>
      <input id="messageInput" class="input" type="text" placeholder="Tulis pesan…" autocomplete="off" />
      <button class="btn primary" id="sendBtn" type="submit"><i class="ri-send-plane-2-line" style="margin-right:6px;"></i>Kirim</button>
      <div id="emojiPicker" class="emoji-picker" aria-hidden="true"></div>
    </form>
  </section>

  <!-- Right Sidebar: Contact Info -->
  <aside class="chat-side" id="chatSide" aria-hidden="true">
    <div class="side-head">
      <div class="side-title">Info Kontak</div>
      <button class="ghost icon-btn" id="closeSideBtn" type="button" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <div class="contact-card" id="contactCardContainer">
      <div style="text-align: center; color: var(--muted);">Pilih kontak untuk melihat info</div>
    </div>
  </aside>
</div>

<script>
  // Login info sudah ada dari PHP - gunakan langsung tanpa perlu fetch
  const LOGIN_ROLE_ID = <?php echo json_encode($login_role_id); ?>;
  const LOGIN_NAME = <?php echo json_encode($login_user['nama']); ?>;
  const LOGIN_ROLE = <?php echo json_encode($login_user['role']); ?>;
  const LOGIN_ID = <?php echo json_encode($login_user['id']); ?>;

  let currentContact = null;
  let contacts = [];
  let messages = [];

  // DOM Elements
  const contactList = document.getElementById('contactList');
  const messageContainer = document.getElementById('msgs');
  const chatForm = document.getElementById('chatForm');
  const messageInput = document.getElementById('messageInput');
  const sendBtn = document.getElementById('sendBtn');
  const threadName = document.getElementById('threadName');
  const threadSub = document.getElementById('threadSub');
  const threadPP = document.getElementById('threadPP');
  const searchInput = document.getElementById('searchInput');
  const chatSide = document.getElementById('chatSide');
  const closeSideBtn = document.getElementById('closeSideBtn');
  const threadHead = document.getElementById('threadHead');
  const contactCardContainer = document.getElementById('contactCardContainer');
  const wrapper = document.querySelector('.chat-wrapper');

  // Helper: Generate kontak dari database langsung via API
  // Kali ini dengan login info di header/body request
  async function fetchContacts() {
    try {
      const response = await fetch('api_kontak.php?login_role=' + LOGIN_ROLE + '&login_id=' + LOGIN_ID, {
        method: 'GET',
        credentials: 'same-origin'
      });
      const data = await response.json();
      if (data.success) {
        contacts = data.contacts || [];
        renderContacts();
        if (!currentContact && contacts.length > 0) {
          selectContact(contacts[0].contact_role_id);
        }
      } else {
        console.error('Error:', data.error);
      }
    } catch (err) {
      console.error('Fetch error:', err);
    }
  }

  // Render contacts list
  function renderContacts() {
    if (contacts.length === 0) {
      contactList.innerHTML = '<div class="empty-state"><i class="ri-inbox-line"></i><p>Tidak ada kontak</p></div>';
      return;
    }

    contactList.innerHTML = contacts.map(c => {
      const role = (c.contact_role_id || '').split('-')[0];
      let imgSrc = '';
      if (role === 'walikelas') imgSrc = 'pp/ppwalikelas.png';
      else if (role === 'piket') imgSrc = 'pp/ppgurupiket.png';
      else imgSrc = 'pp/ppsekre.png';

      const preview = c.preview || '';
      const isActive = currentContact === c.contact_role_id;
      return `
      <a class="list-item ${isActive ? 'active' : ''} ${c.unread_count > 0 ? 'unread' : ''}" 
         href="#" data-role-id="${htmlEscape(c.contact_role_id)}" onclick="selectContact('${htmlEscape(c.contact_role_id)}'); return false;">
        <div class="av sm" style="position:relative;">
          <img src="${imgSrc}" alt="" />
          <span class="online-dot"></span>
        </div>
        <div class="flex1" style="min-width: 0;">
          <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 4px;">
            <div class="title" style="font-weight: 700; font-size: 14px;">${htmlEscape(c.contact_name)}</div>
          </div>
          <div class="preview" style="color: var(--muted); font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${htmlEscape(preview)}</div>
        </div>
        ${c.unread_count > 0 ? `<span class="unread-badge">${c.unread_count}</span>` : ''}
      </a>`;
    }).join('');
  }

  // Select a contact and load messages
  async function selectContact(roleId) {
    currentContact = roleId;
    const contact = contacts.find(c => c.contact_role_id === roleId);
    
    if (!contact) return;

    threadName.textContent = contact.contact_name;
    // Tampilkan status sederhana tanpa jam
    threadSub.textContent = 'Online';
    // show avatar image in thread head based on role
    const thRole = (contact.contact_role_id || '').split('-')[0];
    let thImg = '';
    if (thRole === 'walikelas') thImg = 'pp/ppwalikelas.png';
    else if (thRole === 'piket') thImg = 'pp/ppgurupiket.png';
    else thImg = 'pp/ppsekre.png';
    threadPP.innerHTML = `<img src="${thImg}" alt=""/>`;

    await fetchMessages(roleId);
    // Mark as read when opening
    try {
      await fetch('api_mark_read.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ contact_role_id: roleId, login_role_id: LOGIN_ROLE_ID })
      });
    } catch (e) { console.warn('mark read failed', e); }

    // update local unread_count
    const idx = contacts.findIndex(x => x.contact_role_id === roleId);
    if (idx !== -1) contacts[idx].unread_count = 0;
    renderContacts();
    messageInput.focus();
    updateContactCard(contact);
  }

  // Fetch messages from backend
  async function fetchMessages(roleId) {
    try {
      const response = await fetch('api_pesan.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
          contact_role_id: roleId,
          login_role_id: LOGIN_ROLE_ID
        })
      });
      const data = await response.json();
      if (data.success) {
        messages = data.messages || [];
        renderMessages();
      }
    } catch (err) {
      console.error('Error fetching messages:', err);
    }
  }

  // Render messages in thread
  function renderMessages() {
    if (messages.length === 0) {
      messageContainer.innerHTML = `
        <div id="emptyChat" class="empty-chat">
          <div class="icon"><i class="ri-message-3-line"></i></div>
          <div class="title">Belum ada pesan</div>
          <div class="sub muted">Mulai percakapan dengan menulis pesan di bawah</div>
        </div>
      `;
      return;
    }

    messageContainer.innerHTML = messages.map(msg => `
      <div class="msg ${msg.is_sender ? 'right' : 'left'}">
        <div style="font-weight:700; margin-bottom:4px; opacity:.7;">
          ${htmlEscape(msg.is_sender ? 'Anda' : (msg.sender_name || 'Pengirim'))}
        </div>
        <div>${htmlEscape(msg.konten)}</div>
        <div class="muted" style="font-size:11px; margin-top:4px;">
          ${formatTime(msg.waktu_kirim)}
        </div>
      </div>
    `).join('');

    messageContainer.scrollTop = messageContainer.scrollHeight;
  }

  // Update contact info card
  function updateContactCard(contact) {
    // Determine avatar by role
    const role = (contact.contact_role_id || '').split('-')[0];
    let img = '';
    if (role === 'walikelas') img = 'pp/ppwalikelas.png';
    else if (role === 'piket') img = 'pp/ppgurupiket.png';
    else img = 'pp/ppsekre.png';

    contactCardContainer.innerHTML = `
      <div class="cc-profile">
        <div class="ava-ph lg">
          <img src="${img}" alt="" />
        </div>
        <div class="cc-name">${htmlEscape(contact.contact_name)}</div>
        <div class="cc-telp">+62888777666</div>
        <a class="btn block primary" href="https://web.whatsapp.com/" target="_blank">Hubungi Via WhatsApp</a>
      </div>
    `;
  }

  // Send message
  chatForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const content = messageInput.value.trim();
    if (!content || !currentContact) return;

    messageInput.value = '';
    sendBtn.disabled = true;

    try {
      const response = await fetch('api_kirim.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          login_role_id: LOGIN_ROLE_ID,
          receiver_role_id: currentContact,
          content: content,
          tipe_pesan: 'teks'
        })
      });
      
      const data = await response.json();
      if (data.success) {
        await fetchMessages(currentContact);
        await fetchContacts();
        showToast('Pesan terkirim');
      } else {
        showToast('Gagal mengirim pesan');
        messageInput.value = content;
      }
    } catch (err) {
      console.error('Error sending message:', err);
      showToast('Error: ' + err.message);
      messageInput.value = content;
    } finally {
      sendBtn.disabled = false;
    }
  });

  // Search contacts
  searchInput.addEventListener('input', (e) => {
    const query = e.target.value.toLowerCase();
    const filtered = contacts.filter(c => c.contact_name.toLowerCase().includes(query));
    
    if (filtered.length === 0) {
      contactList.innerHTML = '<div class="empty-state"><i class="ri-search-line"></i><p>Tidak ditemukan</p></div>';
      return;
    }

    contactList.innerHTML = filtered.map(c => `
      <a class="list-item ${currentContact === c.contact_role_id ? 'active' : ''} ${c.unread_count > 0 ? 'unread' : ''}" 
         href="#" data-role-id="${htmlEscape(c.contact_role_id)}" onclick="selectContact('${htmlEscape(c.contact_role_id)}'); return false;">
        <div class="av sm">
          <span>${c.contact_name.charAt(0).toUpperCase()}</span>
        </div>
        <div class="flex1">
          <div class="row1">
            <div class="title ellipsis">${htmlEscape(c.contact_name)}</div>
          </div>
          <div class="preview ellipsis">${htmlEscape(c.preview || '')}</div>
        </div>
        ${c.unread_count > 0 ? `<span class="unread-badge">${c.unread_count}</span>` : ''}
      </a>
    `).join('');
  });

  // Emoji picker (lightweight, uses same messageInput)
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
      b.addEventListener('click', ()=>{ insertAtCaret(messageInput, e+' '); hideEmoji(); });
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

  // Side panel toggle
  function openSide() {
    wrapper.classList.add('side-open');
    chatSide?.setAttribute('aria-hidden', 'false');
  }

  function closeSide() {
    wrapper.classList.remove('side-open');
    chatSide?.setAttribute('aria-hidden', 'true');
  }

  closeSideBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    closeSide();
  });

  threadHead?.addEventListener('click', () => {
    openSide();
  });

  function syncInitial() {
    if (window.innerWidth < 1060) {
      closeSide();
    } else {
      openSide();
    }
  }

  window.addEventListener('resize', syncInitial);
  syncInitial();

  // Poll every 3 seconds
  setInterval(async () => {
    await fetchContacts();
    if (currentContact) {
      await fetchMessages(currentContact);
    }
  }, 3000);

  // Utility functions
  function htmlEscape(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function formatTime(datetime) {
    if (!datetime) return '—';
    const date = new Date(datetime);
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  // Initial load
  fetchContacts();
</script>

<style>
  /* Layout & visual overhaul */
  .chat-wrapper{ position:relative; display:grid; grid-template-columns: 280px 1fr; gap: var(--gap); align-items:stretch; padding-right:332px; }
  .chat-contacts, .chat-thread, .chat-side{ background: var(--surface); border-radius: var(--card-radius); box-shadow: var(--shadow); }
  .chat-contacts{ padding:12px; }
  .chat-thread{ display:flex; flex-direction:column; overflow:hidden; }
  .th-pp{ width:44px; height:44px; border-radius:999px; overflow:hidden; display:inline-block; background: rgba(2,6,23,.04); margin-right:8px; }
  .th-pp img{ width:100%; height:100%; object-fit:cover; display:block; }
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
  .list .list-item{ position:relative; border-radius:12px; padding:8px; display:flex; gap:10px; align-items:stretch; border:1px solid transparent; cursor:pointer; }
  .list .list-item .av.sm{ width:32px; height:32px; border-radius:999px; overflow:hidden; display:grid; place-items:center; background: rgba(2,6,23,.06); font-weight:800; color: var(--muted); }
  html[data-theme="dark"] .list .list-item .av.sm{ background: rgba(255,255,255,.06); }
  .list .list-item .av.sm img{ width:100%; height:100%; object-fit:cover; display:block; }
  .list .list-item .av.sm span{ line-height:1; }
  .online-dot{ position:absolute; right:2px; bottom:2px; width:10px; height:10px; border-radius:999px; background:#22c55e; box-shadow:0 0 0 3px rgba(34,197,94,.12); }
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
  .chat-side .cc-sub{ font-size:12px; }
  .btn.block{ width:100%; }
  .btn.weak{ background: rgba(2,6,23,.04); border:1px solid rgba(148,163,184,.35); color: var(--muted); }
  html[data-theme="dark"] .ava-ph.lg{ background: rgba(255,255,255,.06); }
  /* Adjust spacing and WA button width/centering */
  .chat-side .contact-card{ margin-top: 36px; }
  .chat-side .contact-card .btn.block{ width: 66%; margin: 8px auto 0; display:flex; justify-content:center; padding:8px 12px; font-size:14px; text-decoration: none; }
  .list .list-item .flex1{ flex:1; min-width:0; }
  .list .list-item .row1{ display:flex; align-items:center; gap:8px; }
  .list .list-item .time{ margin-left:auto; font-size:11px; color: var(--muted); }
  .list .list-item .title{ font-weight:700; font-size:14px; }
  .list .list-item .preview{ color: var(--muted); font-size:12px; margin-top:2px; }
  .ellipsis{ white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .unread-badge{ background: var(--primary); color:#fff; border-radius:999px; width:24px; height:24px; display:inline-flex; align-items:center; justify-content:center; font-weight:800; font-size:12px; flex-shrink:0; }
  /* Contact info panel styles */
  .chat-side .cc-profile{ gap:12px; padding-top:16px; }
  .chat-side .cc-profile img{ width:100px; height:100px; border-radius:999px; object-fit:cover; }
  .ava-ph.lg{ width:100px; height:100px; border-radius:999px; display:flex; align-items:center; justify-content:center; background: rgba(2,6,23,.06); font-weight:800; font-size:32px; color: var(--muted); }
  .ava-ph.lg img{ width:100%; height:100%; border-radius:999px; object-fit:cover; }
  .chat-side .cc-name{ font-weight:800; font-size:20px; margin-top:8px; }
  .chat-side .cc-sub{ font-size:13px; color: var(--muted); }
  .chat-side .cc-telp{ font-size:14px; color: var(--muted); }
  .btn.block.primary{ width:100%; margin:12px 0 0; }
  html[data-theme="dark"] .ava-ph.lg{ background: rgba(255,255,255,.06); }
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
  /* Emoji Picker */
  .chat-input.with-emoji{ position: relative; }
  .emoji-picker{ position:absolute; bottom: calc(100% + 8px); left: 6px; width:280px; background: var(--surface); border:1px solid var(--border); border-radius:12px; box-shadow: 0 12px 30px rgba(2,6,23,.18); padding:8px; z-index: 30; }
  .emoji-picker::after{ content:''; position:absolute; left:14px; bottom:-6px; width:10px; height:10px; background: var(--surface); border-left:1px solid var(--border); border-bottom:1px solid var(--border); transform: rotate(45deg); box-shadow: 2px 2px 0 rgba(0,0,0,0.02); }
  .emoji-picker[aria-hidden="true"]{ display:none; }
  .emoji-grid{ display:grid; grid-template-columns: repeat(7, 1fr); gap:6px; }
  .emoji-item{ width:28px; height:28px; border-radius:8px; background: transparent; border:0; line-height:1; font-size:18px; cursor:pointer; }
  .emoji-item:hover{ background: rgba(2,6,23,.06); }
  html[data-theme="dark"] .emoji-item:hover{ background: rgba(255,255,255,.06); }
  #emojiBtn{ color: var(--muted); }
</style>

<?php
$content = ob_get_clean();
render_page('Obrolan', 'obrolan', $content);
?>
