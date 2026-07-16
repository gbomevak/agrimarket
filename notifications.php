<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$__page = 'notifications'; $__title = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Notifications</h1>
    <p class="sub">Offers, market alerts and account activity.</p>
  </div>
  <button class="btn btn-ghost" id="markAll">Mark all read</button>
</div>

<div class="card">
  <div class="card-body" style="padding:0">
    <div id="nList"><div class="muted" style="padding:20px">Loading…</div></div>
  </div>
</div>

<script>
const ICONS = { offer:'📩', message:'💬', info:'🔔', order:'📊', price:'📈', system:'🔔' };

function icon(type){ return ICONS[type] || '🔔'; }

async function load(){
  const d = await api('/api/notifications.php');
  const list = document.getElementById('nList');
  if(!d.items.length){ list.innerHTML = '<div class="muted" style="padding:20px">No notifications yet.</div>'; return; }
  list.innerHTML = d.items.map(n => `
    <div class="notif-item ${n.is_read?'':'unread'}" data-id="${n.id}" data-link="${esc(n.link||'')}">
      <div class="notif-icon">${icon(n.type)}</div>
      <div class="notif-content" style="flex:1">
        <div class="notif-title">${esc(n.title)} ${n.is_read?'':'<span class="notif-dot"></span>'}</div>
        ${n.body?`<div class="notif-text muted" style="font-size:.85rem;margin-top:2px">${esc(n.body)}</div>`:''}
        <div class="notif-time muted" style="font-size:.75rem;margin-top:4px">${timeAgo(n.created_at+' UTC')}</div>
      </div>
    </div>`).join('');

  list.querySelectorAll('.notif-item').forEach(el => {
    el.addEventListener('click', async () => {
      const id = el.dataset.id, link = el.dataset.link;
      if(el.classList.contains('unread')){
        try{ await api('/api/notifications.php',{method:'POST',body:{id:parseInt(id,10)}}); }catch(_){}
        el.classList.remove('unread');
        const dot = el.querySelector('.notif-dot'); if(dot) dot.remove();
        if(window.refreshUnread) window.refreshUnread();
      }
      if(link){
        const dest = link.charAt(0)==='/' ? (window.__BASE||'/').replace(/\/$/,'') + link : link;
        window.location.href = dest;
      }
    });
  });
}

document.getElementById('markAll').addEventListener('click', async () => {
  try{ await api('/api/notifications.php?action=read_all',{method:'POST',body:{action:'read_all'}}); toast('All marked read','ok'); await load(); if(window.refreshUnread) window.refreshUnread(); }catch(_){}
});

load();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
