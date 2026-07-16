<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/market_engine.php';
require_login();
$pdo = db();
maybe_tick($pdo);
$prices = latest_prices($pdo);
$__page = 'trading'; $__title = 'Trading Floor';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Trading Floor</h1><p>Place orders, watch the live order book and recent trades</p></div></div>

<div class="toolbar">
  <select id="prodSel" style="min-width:220px">
    <?php foreach ($prices as $p): ?>
      <option value="<?= $p['id'] ?>" data-unit="<?= htmlspecialchars($p['unit']) ?>"><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['unit']) ?>)</option>
    <?php endforeach; ?>
  </select>
  <span class="spacer"></span>
  <div>Current: <span class="big-price" id="curPrice" style="font-size:1.5rem">—</span></div>
</div>

<div class="trade-grid">
  <!-- LEFT -->
  <div>
    <div class="card" style="margin-bottom:16px">
      <div class="card-head"><h3 id="chartName">Price</h3></div>
      <div class="card-body"><canvas id="tChart" height="80"></canvas></div>
    </div>

    <div class="card" style="margin-bottom:16px">
      <div class="card-head"><h3>Order Book</h3></div>
      <div class="orderbook">
        <div class="ob-col ob-asks"><h4 class="clr-dn">Asks (Sell)</h4><div id="asks"></div></div>
        <div class="ob-col ob-bids"><h4 class="clr-up">Bids (Buy)</h4><div id="bids"></div></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Recent Trades</h3></div>
      <div class="tbl-wrap"><table>
        <thead><tr><th>Side</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Time</th></tr></thead>
        <tbody id="trades"><tr><td colspan="4" class="empty">No trades yet</td></tr></tbody>
      </table></div>
    </div>
  </div>

  <!-- RIGHT -->
  <div>
    <div class="card" style="margin-bottom:16px">
      <div class="card-head"><h3>Place Order</h3></div>
      <div class="card-body">
        <div class="side-toggle">
          <button class="btn" id="buyBtn" data-side="buy">BUY</button>
          <button class="btn" id="sellBtn" data-side="sell">SELL</button>
        </div>
        <div class="side-toggle">
          <button class="btn btn-sm" id="mktBtn" data-type="market">Market</button>
          <button class="btn btn-sm" id="limBtn" data-type="limit">Limit</button>
        </div>
        <div class="field"><label>Quantity</label><input type="number" id="qty" class="mono" min="1" value="10"></div>
        <div class="field" id="priceField" style="display:none"><label>Limit Price (FCFA)</label><input type="number" id="limPrice" class="mono" min="1"></div>

        <div class="summary-box">
          <div class="row"><span class="muted">Commodity</span><span id="sumProd">—</span></div>
          <div class="row"><span class="muted">Side</span><span id="sumSide">—</span></div>
          <div class="row"><span class="muted">Price</span><span class="mono" id="sumPrice">—</span></div>
          <div class="row"><span class="muted">Est. total</span><span class="mono" id="sumTotal" style="font-weight:700">—</span></div>
        </div>
        <button class="btn btn-gold btn-block" id="placeBtn">Place Order</button>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>My Active Orders</h3></div>
      <div class="tbl-wrap"><table>
        <thead><tr><th>Side</th><th class="num">Price</th><th class="num">Qty</th><th></th></tr></thead>
        <tbody id="myOrders"><tr><td colspan="4" class="empty">None</td></tr></tbody>
      </table></div>
    </div>
  </div>
</div>

<script>
let side='buy', otype='market', curPrice=0, tChart, book={};
const sel = document.getElementById('prodSel');

function selName(){ return sel.options[sel.selectedIndex].text; }
function selUnit(){ return sel.options[sel.selectedIndex].dataset.unit; }

function setSide(s){ side=s;
  document.getElementById('buyBtn').className='btn'+(s==='buy'?' btn-up':'');
  document.getElementById('sellBtn').className='btn'+(s==='sell'?' btn-dn':'');
  updateSummary();
}
function setType(t){ otype=t;
  document.getElementById('mktBtn').className='btn btn-sm'+(t==='market'?' btn-gold':'');
  document.getElementById('limBtn').className='btn btn-sm'+(t==='limit'?' btn-gold':'');
  document.getElementById('priceField').style.display = t==='limit'?'block':'none';
  updateSummary();
}
function orderPrice(){
  return otype==='limit' ? (parseInt(document.getElementById('limPrice').value)||0) : curPrice;
}
function updateSummary(){
  const qty = parseFloat(document.getElementById('qty').value)||0;
  const price = orderPrice();
  document.getElementById('sumProd').textContent = selName();
  const sideEl = document.getElementById('sumSide');
  sideEl.innerHTML = `<span class="${side==='buy'?'clr-up':'clr-dn'}">${side.toUpperCase()}</span>`;
  document.getElementById('sumPrice').textContent = fmt(price);
  document.getElementById('sumTotal').textContent = fmt(price*qty);
}

document.getElementById('buyBtn').onclick=()=>setSide('buy');
document.getElementById('sellBtn').onclick=()=>setSide('sell');
document.getElementById('mktBtn').onclick=()=>setType('market');
document.getElementById('limBtn').onclick=()=>setType('limit');
document.getElementById('qty').addEventListener('input',updateSummary);
document.getElementById('limPrice').addEventListener('input',updateSummary);
sel.addEventListener('change',()=>{ loadBook(); loadChart(); });

function renderBook(){
  const maxAsk = Math.max(1,...(book.asks||[]).map(a=>+a.qty));
  const maxBid = Math.max(1,...(book.bids||[]).map(b=>+b.qty));
  document.getElementById('asks').innerHTML = (book.asks||[]).length
    ? book.asks.map(a=>`<div class="ob-row"><span class="bar" style="width:${(+a.qty/maxAsk*100)}%"></span><span class="ob-price">${fmtNum(a.price_fcfa)}</span><span>${(+a.qty).toFixed(0)}</span></div>`).join('')
    : '<div class="ob-row muted3">No asks</div>';
  document.getElementById('bids').innerHTML = (book.bids||[]).length
    ? book.bids.map(b=>`<div class="ob-row"><span class="bar" style="width:${(+b.qty/maxBid*100)}%"></span><span class="ob-price">${fmtNum(b.price_fcfa)}</span><span>${(+b.qty).toFixed(0)}</span></div>`).join('')
    : '<div class="ob-row muted3">No bids</div>';
  document.getElementById('trades').innerHTML = (book.trades||[]).length
    ? book.trades.map(t=>`<tr><td><span class="${t.side==='buy'?'clr-up':'clr-dn'}">${t.side.toUpperCase()}</span></td><td class="num">${fmtNum(t.price_fcfa)}</td><td class="num">${(+t.quantity).toFixed(0)}</td><td class="num muted">${timeAgo(t.updated_at)}</td></tr>`).join('')
    : '<tr><td colspan="4" class="empty">No trades yet</td></tr>';
  document.getElementById('myOrders').innerHTML = (book.my_orders||[]).length
    ? book.my_orders.map(o=>`<tr><td><span class="${o.side==='buy'?'clr-up':'clr-dn'}">${o.side.toUpperCase()}</span> <span class="badge badge-${o.status}">${o.status}</span></td><td class="num">${fmtNum(o.price_fcfa)}</td><td class="num">${(+o.quantity).toFixed(0)}</td><td><button class="btn btn-sm btn-ghost" onclick="cancelOrder(${o.id})">Cancel</button></td></tr>`).join('')
    : '<tr><td colspan="4" class="empty">None</td></tr>';
}

async function loadBook(){
  try{
    book = await api('/api/orders.php?product_id=' + sel.value);
    const old = curPrice; curPrice = +book.current_price;
    const cp = document.getElementById('curPrice');
    cp.textContent = fmt(curPrice);
    if(old && curPrice!==old) flash(cp, curPrice>old?'up':'dn');
    renderBook(); updateSummary();
  }catch(_){}
}

async function loadChart(){
  const d = await api('/api/prices.php?history=' + sel.value + '&limit=40');
  document.getElementById('chartName').textContent = selName() + ' — Live';
  const labels = d.history.map(h=>new Date(h.recorded_at.replace(' ','T')+'Z').toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'}));
  const data = d.history.map(h=>+h.price_fcfa);
  if(tChart) tChart.destroy();
  tChart = new Chart(document.getElementById('tChart'),{
    type:'line',
    data:{labels,datasets:[{data,borderColor:'#E7B23D',backgroundColor:'rgba(231,178,61,.1)',fill:true,tension:.25,pointRadius:0,borderWidth:2}]},
    options:{plugins:{legend:{display:false}},scales:{x:{ticks:{color:'#9AB5A0',maxTicksLimit:6},grid:{color:'#28402E'}},y:{ticks:{color:'#9AB5A0'},grid:{color:'#28402E'}}}}
  });
}

async function placeOrder(){
  const qty = parseFloat(document.getElementById('qty').value)||0;
  if(qty<=0){ toast('Enter a valid quantity','err'); return; }
  const price = orderPrice();
  if(otype==='limit' && price<=0){ toast('Enter a limit price','err'); return; }
  const btn = document.getElementById('placeBtn'); btn.disabled=true;
  try{
    const d = await api('/api/orders.php',{method:'POST',body:{
      product_id:+sel.value, side, order_type:otype, quantity:qty, price_fcfa:price
    }});
    toast(`Order ${d.status} · ${side.toUpperCase()} ${qty} @ ${fmt(d.price_fcfa)}`,'ok');
    await loadBook();
  }finally{ btn.disabled=false; }
}
async function cancelOrder(id){
  try{ await api('/api/orders.php',{method:'DELETE',body:{id}}); toast('Order cancelled','ok'); await loadBook(); }catch(_){}
}
document.getElementById('placeBtn').addEventListener('click',placeOrder);

setSide('buy'); setType('market');
loadBook(); loadChart();
setInterval(loadBook,4000);
setInterval(loadChart,20000);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
