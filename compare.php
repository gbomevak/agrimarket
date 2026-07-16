<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/market_engine.php';
$pdo = db();
maybe_tick($pdo);
$prices = latest_prices($pdo);

$__u = current_user();
$__page = 'compare'; $__title = 'Compare Prices';
$__public = !$__u;
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Compare Prices</h1><p>Side-by-side commodity comparison with price trends</p></div>
</div>

<div class="toolbar">
  <input type="text" id="search" placeholder="Filter commodities…">
</div>

<div class="grid grid-3" id="cmpGrid"></div>

<script>
const PRICES = <?= json_encode($prices) ?>.map(p => ({...p, price_fcfa:+p.price_fcfa, change_pct:+p.change_pct}));

function sparkSVG(data){
  if(!data.length) return '';
  const w=260, h=44, min=Math.min(...data), max=Math.max(...data), rng=(max-min)||1;
  const pts = data.map((v,i) => `${(i/(data.length-1))*w},${h-((v-min)/rng)*(h-6)-3}`).join(' ');
  const up = data[data.length-1] >= data[0];
  const col = up ? '#4ECB71' : '#E24A42';
  return `<svg class="spark" viewBox="0 0 ${w} ${h}" preserveAspectRatio="none">
    <polyline points="${pts}" fill="none" stroke="${col}" stroke-width="2"/></svg>`;
}

async function render(){
  const q = document.getElementById('search').value.toLowerCase();
  const list = PRICES.filter(p => !q || p.name.toLowerCase().includes(q));
  const grid = document.getElementById('cmpGrid');
  grid.innerHTML = list.map(p => `
    <div class="card"><div class="card-body">
      <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div><h3>${esc(p.name)}</h3><span class="chip">${esc(p.category)}</span></div>
        <div style="text-align:right">
          <div class="mono" style="font-size:1.3rem;font-weight:700">${fmtNum(p.price_fcfa)}</div>
          <div class="muted3" style="font-size:.72rem">FCFA / ${esc(p.unit)}</div>
        </div>
      </div>
      <div style="margin:10px 0">${fmtChg(p.change_pct)}</div>
      <div class="spark-holder" data-pid="${p.id}"><div class="muted3" style="font-size:.75rem">loading trend…</div></div>
    </div></div>`).join('');
  // load sparklines
  for(const p of list){
    try{
      const d = await api('/api/prices.php?history=' + p.id + '&limit=40');
      const holder = grid.querySelector(`.spark-holder[data-pid="${p.id}"]`);
      if(holder) holder.innerHTML = sparkSVG(d.history.map(h => +h.price_fcfa));
    }catch(_){}
  }
}
document.getElementById('search').addEventListener('input', render);
render();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
