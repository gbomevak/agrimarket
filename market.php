<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/market_engine.php';
$pdo = db();
maybe_tick($pdo);
$prices = latest_prices($pdo);
$categories = array_values(array_unique(array_map(fn($p) => $p['category'], $prices)));
sort($categories);

$__u = current_user();
$__page = 'market'; $__title = 'Live Market';
$__public = !$__u;   // public layout when logged out
require __DIR__ . '/includes/header.php';
?>
<?php if ($__public): ?>
<div class="ticker">
  <div class="ticker-track">
    <?php for ($k=0;$k<2;$k++): foreach ($prices as $p): $up=$p['change_pct']>=0; ?>
      <span class="ticker-item"><span class="ticker-dot">●</span> <?= htmlspecialchars($p['name']) ?>
        <strong><?= fcfa_num($p['price_fcfa']) ?></strong> FCFA/<?= htmlspecialchars($p['unit']) ?>
        <span class="<?= $up?'clr-up':'clr-dn' ?>"><?= $up?'▲':'▼' ?> <?= ($up?'+':'').number_format($p['change_pct'],2) ?>%</span>
      </span>
    <?php endforeach; endfor; ?>
  </div>
</div>
<?php endif; ?>

<div class="page-head">
  <div><h1>Live Market</h1><p>Real-time commodity prices · updates every 5 seconds</p></div>
</div>

<div class="toolbar">
  <input type="text" id="search" placeholder="Search commodity…">
  <select id="catFilter">
    <option value="">All categories</option>
    <?php foreach ($categories as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
  </select>
  <span class="spacer"></span>
  <span class="chip mono" id="clock"></span>
</div>

<div class="card">
  <div class="tbl-wrap">
    <table id="mktTbl">
      <thead><tr>
        <th class="sortable" data-k="name">Commodity</th>
        <th class="sortable" data-k="category">Category</th>
        <th>Unit</th>
        <th class="num sortable" data-k="price_fcfa">Price</th>
        <th class="num sortable" data-k="change_pct">Change</th>
        <?php if ($__u): ?><th></th><?php endif; ?>
      </tr></thead>
      <tbody id="mktBody"></tbody>
    </table>
  </div>
</div>

<?php if ($__u): ?>
<div class="card" id="chartCard" style="margin-top:16px; display:none">
  <div class="card-head"><h3 id="chartTitle">Price History</h3>
    <button class="btn btn-sm btn-ghost" onclick="document.getElementById('chartCard').style.display='none'">✕ Close</button></div>
  <div class="card-body"><canvas id="histChart" height="90"></canvas></div>
</div>
<?php endif; ?>

<script>
const IS_AUTH = <?= $__u ? 'true' : 'false' ?>;
let PRICES = <?= json_encode($prices) ?>.map(p => ({...p, price_fcfa:+p.price_fcfa, change_pct:+p.change_pct}));
let sortKey = 'name', sortDir = 1;

function render(){
  const q = document.getElementById('search').value.toLowerCase();
  const cat = document.getElementById('catFilter').value;
  let rows = PRICES.filter(p =>
    (!q || p.name.toLowerCase().includes(q)) && (!cat || p.category === cat));
  rows.sort((a,b) => {
    let x=a[sortKey], y=b[sortKey];
    if(typeof x==='string'){ x=x.toLowerCase(); y=y.toLowerCase(); }
    return (x<y?-1:x>y?1:0)*sortDir;
  });
  const body = document.getElementById('mktBody');
  body.innerHTML = rows.map(p => `
    <tr>
      <td><strong>${esc(p.name)}</strong></td>
      <td><span class="chip">${esc(p.category)}</span></td>
      <td class="muted">${esc(p.unit)}</td>
      <td class="num price-cell" data-pid="${p.id}">${fmtNum(p.price_fcfa)} FCFA</td>
      <td class="num">${fmtChg(p.change_pct)}</td>
      ${IS_AUTH ? `<td class="num"><button class="btn btn-sm btn-ghost" onclick="showChart(${p.id},'${esc(p.name)}')">📈 Chart</button></td>` : ''}
    </tr>`).join('');
}

document.getElementById('search').addEventListener('input', render);
document.getElementById('catFilter').addEventListener('change', render);
document.querySelectorAll('th.sortable').forEach(th => th.addEventListener('click', () => {
  const k = th.dataset.k;
  if(sortKey === k) sortDir *= -1; else { sortKey = k; sortDir = 1; }
  render();
}));

async function tick(){
  try{
    const d = await api('/api/prices.php?tick=1');
    const byId = {}; d.prices.forEach(p => byId[p.id]=p);
    PRICES = PRICES.map(p => {
      const n = byId[p.id]; if(!n) return p;
      return {...p, price_fcfa:+n.price_fcfa, change_pct:+n.change_pct};
    });
    const cells = {};
    document.querySelectorAll('#mktBody .price-cell').forEach(c => cells[c.dataset.pid]=c);
    render();
    // flash changed
    document.querySelectorAll('#mktBody .price-cell').forEach(c => {
      const old = cells[c.dataset.pid]; if(!old) return;
      const ov = parseInt(old.textContent.replace(/\D/g,''))||0;
      const nv = parseInt(c.textContent.replace(/\D/g,''))||0;
      if(nv!==ov) flash(c, nv>ov?'up':'dn');
    });
  }catch(_){}
}

let chart;
async function showChart(pid, name){
  if(!IS_AUTH) return;
  const card = document.getElementById('chartCard');
  card.style.display = 'block';
  document.getElementById('chartTitle').textContent = name + ' — Price History';
  const d = await api('/api/prices.php?history=' + pid + '&limit=60');
  const labels = d.history.map(h => new Date(h.recorded_at.replace(' ','T')+'Z').toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}));
  const data = d.history.map(h => +h.price_fcfa);
  if(chart) chart.destroy();
  chart = new Chart(document.getElementById('histChart'), {
    type:'line',
    data:{labels, datasets:[{label:name, data, borderColor:'#E7B23D', backgroundColor:'rgba(231,178,61,.1)', fill:true, tension:.25, pointRadius:0, borderWidth:2}]},
    options:{plugins:{legend:{display:false}}, scales:{
      x:{ticks:{color:'#9AB5A0',maxTicksLimit:8},grid:{color:'#28402E'}},
      y:{ticks:{color:'#9AB5A0'},grid:{color:'#28402E'}}}}
  });
  card.scrollIntoView({behavior:'smooth', block:'nearest'});
}

function clock(){ document.getElementById('clock').textContent = new Date().toLocaleTimeString(); }
render(); clock(); setInterval(clock,1000); setInterval(tick,5000);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
