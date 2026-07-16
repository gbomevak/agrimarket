<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();
$me = current_user();

// data for the New Offer modal (traders)
$farmers = [];
$products = [];
if ($me['role'] === 'trader') {
    $farmers = $pdo->query("SELECT id,name,location FROM users WHERE role='farmer' AND is_active=1 ORDER BY name")->fetchAll();
    $products = $pdo->query("SELECT id,name,unit,base_price_fcfa FROM products WHERE is_active=1 ORDER BY name")->fetchAll();
}

$__page = 'offers'; $__title = 'Negotiations';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Negotiations</h1><p>Offers, counter-offers and chat with your counterparts</p></div>
  <?php if ($me['role'] === 'trader'): ?>
    <button class="btn btn-gold" id="newOfferBtn">＋ New Offer</button>
  <?php endif; ?>
</div>

<?php if ($me['role'] === 'trader'): ?>
<div class="card" style="margin-bottom:16px">
  <div class="card-head"><h3>Browse Farmers</h3></div>
  <div class="card-body">
    <div class="grid grid-3">
      <?php foreach ($farmers as $f): ?>
        <div class="chip" style="padding:10px 14px"><strong><?= htmlspecialchars($f['name']) ?></strong><br><span class="muted3">📍 <?= htmlspecialchars($f['location'] ?: 'Cameroon') ?></span></div>
      <?php endforeach; ?>
      <?php if (!$farmers): ?><p class="muted">No farmers registered yet.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<div id="threads"><p class="empty">Loading negotiations…</p></div>

<script>
const ME = <?= json_encode(['id'=>(int)$me['id'],'role'=>$me['role'],'name'=>$me['name']]) ?>;
<?php if ($me['role']==='trader'): ?>
const FARMERS = <?= json_encode($farmers) ?>;
const PRODUCTS = <?= json_encode($products) ?>;
<?php endif; ?>
let THREADS = [];

function statusBadge(s){ return `<span class="badge badge-${s}">${s}</span>`; }
function total(o){ return o.price_fcfa * o.quantity; }

function lastActionable(offers){
  // last offer that's pending and not sent by me → I can act on it
  for(let i=offers.length-1;i>=0;i--){
    if(offers[i].status==='pending') return offers[i];
  }
  return null;
}

function renderThreads(){
  const wrap = document.getElementById('threads');
  if(!THREADS.length){ wrap.innerHTML = '<p class="empty">No negotiations yet.'+(ME.role==='trader'?' Click “New Offer” to start one.':'')+'</p>'; return; }
  wrap.innerHTML = THREADS.map(t => {
    const offers = t.offers;
    const first = offers[0];
    const act = lastActionable(offers);
    const canAct = act && ME.role!=='admin' && act.by_role !== ME.role; // can respond if the pending one wasn't mine
    const bubbles = offers.map(o => `
      <div class="offer-bubble ${o.by_role}">
        <div class="bubble-head">
          <span><strong>${esc(o.by_role==='trader'?o.trader_name:o.farmer_name)}</strong>
            <span class="badge badge-${o.by_role}">${o.by_role}</span></span>
          <span class="muted3">${timeAgo(o.created_at)} · ${statusBadge(o.status)}</span>
        </div>
        <div class="bubble-price">${fmt(o.price_fcfa)} <span class="muted3" style="font-size:.8rem">/ ${esc(o.product_unit)}</span></div>
        <div class="muted" style="font-size:.82rem">Qty: ${o.quantity} ${esc(o.product_unit)} · Total: ${fmt(total(o))}</div>
        ${o.message?`<div style="margin-top:6px">${esc(o.message)}</div>`:''}
      </div>`).join('');

    const actions = canAct ? `
      <div style="display:flex;gap:8px;margin-top:10px">
        <button class="btn btn-sm btn-up" onclick="respond(${act.id},'accept')">Accept</button>
        <button class="btn btn-sm btn-dn" onclick="respond(${act.id},'reject')">Reject</button>
        <button class="btn btn-sm" onclick="counterForm(${act.id},'${esc(first.product_unit)}',${act.quantity})">Counter</button>
      </div>` : '';

    return `
    <div class="card thread">
      <div class="card-head">
        <h3>${esc(first.product_name)} · ${esc(first.trader_name)} ⇌ ${esc(first.farmer_name)}</h3>
        ${statusBadge(offers[offers.length-1].status)}
      </div>
      <div class="card-body">
        ${bubbles}
        ${actions}
        <div id="counter-${t.root_id}"></div>
        <div class="chat-box">
          <div class="chat-list" id="chat-${t.root_id}"><div class="muted3" style="font-size:.8rem">Loading chat…</div></div>
          <div class="chat-input">
            <input type="text" id="chatIn-${t.root_id}" placeholder="Type a message…">
            <button class="btn btn-gold btn-sm" onclick="sendChat(${t.root_id})">Send</button>
          </div>
        </div>
      </div>
    </div>`;
  }).join('');
  THREADS.forEach(t => { loadChat(t.root_id); bindChatEnter(t.root_id); });
}

function bindChatEnter(rid){
  const inp = document.getElementById('chatIn-'+rid);
  if(inp) inp.addEventListener('keydown', e=>{ if(e.key==='Enter') sendChat(rid); });
}

async function loadThreads(){
  try{
    const d = await api('/api/offers.php');
    THREADS = d.threads;
    renderThreads();
  }catch(_){}
}

async function respond(offerId, response, extra={}){
  try{
    await api('/api/offers.php?action=respond',{method:'POST',body:{offer_id:offerId, response, ...extra}});
    toast('Done','ok'); await loadThreads();
  }catch(_){}
}

function counterForm(offerId, unit, qty){
  const holder = event.target.closest('.card-body').querySelector('[id^="counter-"]');
  holder.innerHTML = `
    <div class="summary-box">
      <div class="form-row">
        <div class="field"><label>New price (FCFA)</label><input type="number" class="mono" id="cp-${offerId}" min="1"></div>
        <div class="field"><label>Quantity (${esc(unit)})</label><input type="number" class="mono" id="cq-${offerId}" value="${qty}" min="1"></div>
      </div>
      <div class="field"><label>Message (optional)</label><input type="text" id="cm-${offerId}"></div>
      <button class="btn btn-gold btn-sm" onclick="sendCounter(${offerId})">Send counter-offer</button>
    </div>`;
}
async function sendCounter(offerId){
  const price = parseInt(document.getElementById('cp-'+offerId).value)||0;
  const qty = parseFloat(document.getElementById('cq-'+offerId).value)||0;
  const msg = document.getElementById('cm-'+offerId).value;
  if(price<=0||qty<=0){ toast('Enter price and quantity','err'); return; }
  await respond(offerId,'counter',{price_fcfa:price, quantity:qty, message:msg});
}

async function loadChat(rid){
  try{
    const d = await api('/api/messages.php?root_id=' + rid);
    const box = document.getElementById('chat-'+rid);
    if(!box) return;
    box.innerHTML = d.messages.length
      ? d.messages.map(m=>`<div class="chat-msg ${m.mine?'me':'them'}"><div style="font-size:.7rem;opacity:.7">${esc(m.sender_name)} · ${timeAgo(m.created_at)}</div>${esc(m.content)}</div>`).join('')
      : '<div class="muted3" style="font-size:.8rem">No messages yet — say hello.</div>';
    box.scrollTop = box.scrollHeight;
  }catch(_){}
}
async function sendChat(rid){
  const inp = document.getElementById('chatIn-'+rid);
  const content = inp.value.trim();
  if(!content) return;
  inp.value='';
  try{ await api('/api/messages.php',{method:'POST',body:{root_id:rid, content}}); await loadChat(rid); }catch(_){}
}

<?php if ($me['role']==='trader'): ?>
function openNewOffer(){
  openModal(`
    <div class="modal-head"><h3>New Offer</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div class="modal-body">
      <div class="field"><label>Farmer</label><select id="of-farmer">${FARMERS.map(f=>`<option value="${f.id}">${esc(f.name)} — ${esc(f.location||'CM')}</option>`).join('')}</select></div>
      <div class="field"><label>Commodity</label><select id="of-prod">${PRODUCTS.map(p=>`<option value="${p.id}" data-unit="${esc(p.unit)}" data-base="${p.base_price_fcfa}">${esc(p.name)} (${esc(p.unit)})</option>`).join('')}</select></div>
      <div class="form-row">
        <div class="field"><label>Quantity</label><input type="number" id="of-qty" class="mono" value="100" min="1"></div>
        <div class="field"><label>Price / unit (FCFA)</label><input type="number" id="of-price" class="mono" min="1"></div>
      </div>
      <div class="field"><label>Message (optional)</label><textarea id="of-msg" rows="2"></textarea></div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-gold" onclick="submitOffer()">Send Offer</button>
    </div>`);
  const prod = document.getElementById('of-prod');
  const setBase = () => { document.getElementById('of-price').value = prod.options[prod.selectedIndex].dataset.base; };
  prod.addEventListener('change', setBase); setBase();
}
async function submitOffer(){
  const prod = document.getElementById('of-prod');
  const body = {
    farmer_id:+document.getElementById('of-farmer').value,
    product_id:+prod.value,
    unit: prod.options[prod.selectedIndex].dataset.unit,
    quantity:parseFloat(document.getElementById('of-qty').value)||0,
    price_fcfa:parseInt(document.getElementById('of-price').value)||0,
    message:document.getElementById('of-msg').value
  };
  if(body.quantity<=0||body.price_fcfa<=0){ toast('Enter quantity and price','err'); return; }
  try{ await api('/api/offers.php?action=create',{method:'POST',body}); closeModal(); toast('Offer sent','ok'); await loadThreads(); }catch(_){}
}
document.getElementById('newOfferBtn').addEventListener('click', openNewOffer);
<?php endif; ?>

loadThreads();
setInterval(()=>THREADS.forEach(t=>loadChat(t.root_id)), 20000);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
