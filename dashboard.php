<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/market_engine.php';
require_login();
$pdo = db();
maybe_tick($pdo);
$me = current_user();
$prices = latest_prices($pdo);

// stats
$totalCommodities = count($prices);
$biggest = null;
foreach ($prices as $p) { if ($biggest === null || abs($p['change_pct']) > abs($biggest['change_pct'])) $biggest = $p; }

$openNeg = 0;
if ($me['role'] === 'admin') {
    $openNeg = (int)$pdo->query("SELECT COUNT(*) FROM offers WHERE status='pending'")->fetchColumn();
} else {
    $st = $pdo->prepare("SELECT COUNT(*) FROM offers WHERE status='pending' AND (trader_id=? OR farmer_id=?)");
    $st->execute([$me['id'],$me['id']]);
    $openNeg = (int)$st->fetchColumn();
}

$__page = 'dashboard'; $__title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Welcome, <?= htmlspecialchars(explode(' ', $me['name'])[0]) ?></h1>
  <p><?= ucfirst($me['role']) ?> dashboard · live market overview</p></div>
  <?php if ($me['role'] === 'admin'): ?>
    <button class="btn btn-gold" id="runUpdate">⟳ Run market update now</button>
  <?php endif; ?>
</div>

<div class="grid grid-4" style="margin-bottom:20px">
  <div class="stat"><div class="stat-label">Commodities</div><div class="stat-value"><?= $totalCommodities ?></div><div class="stat-sub muted">tracked live</div></div>
  <div class="stat"><div class="stat-label">Biggest Mover</div>
    <div class="stat-value" style="font-size:1.2rem"><?= htmlspecialchars($biggest['name'] ?? '—') ?></div>
    <div class="stat-sub"><?php if($biggest){ $up=$biggest['change_pct']>=0; ?><span class="<?= $up?'clr-up':'clr-dn' ?>"><?= $up?'▲':'▼' ?> <?= ($up?'+':'').number_format($biggest['change_pct'],2) ?>%</span><?php } ?></div>
  </div>
  <div class="stat"><div class="stat-label">Open Negotiations</div><div class="stat-value"><?= $openNeg ?></div><div class="stat-sub muted">pending action</div></div>
  <div class="stat"><div class="stat-label">FCFA Rate</div><div class="stat-value" style="font-size:1.3rem">655</div><div class="stat-sub muted">1 USD (BCEAO)</div></div>
</div>

<div class="grid grid-3">
  <div class="card" style="grid-column:span 2">
    <div class="card-head"><h3>Live Market · Top 8</h3><a href="market.php" class="btn btn-sm btn-ghost">Full market →</a></div>
    <div class="tbl-wrap">
      <table id="dashTbl">
        <thead><tr><th>Commodity</th><th class="num">Price</th><th class="num">Change</th></tr></thead>
        <tbody id="dashBody"></tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3><?php
      echo $me['role']==='farmer' ? '🌱 Selling Tip' : ($me['role']==='trader' ? '💼 Trading Tip' : '⚙ Admin Tip');
    ?></h3></div>
    <div class="card-body">
      <?php if ($me['role']==='farmer'): ?>
        <p class="muted">Watch commodities trending upward before accepting offers. Cash crops like <strong>Cocoa</strong> and <strong>Coffee</strong> tend to fetch the highest FCFA per kg.</p>
        <div class="divider"></div>
        <p>Open <a href="offers.php">Negotiations</a> to review trader offers, or head to the <a href="trading.php">Trading Floor</a> to sell directly.</p>
      <?php elseif ($me['role']==='trader'): ?>
        <p class="muted">Send offers when prices dip below the base rate. Use the <strong>New Offer</strong> tool to reach farmers directly and negotiate volume discounts.</p>
        <div class="divider"></div>
        <p>Start in <a href="offers.php">Negotiations</a> → New Offer, or browse the <a href="trading.php">Trading Floor</a> order book.</p>
      <?php else: ?>
        <p class="muted">Keep the market lively — run a price update, manage commodities, and review negotiations from the admin tools.</p>
        <div class="divider"></div>
        <p>Jump to <a href="admin/reports.php">Reports</a> for system-wide statistics.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
let DASH = <?= json_encode(array_slice($prices,0,8)) ?>.map(p=>({...p,price_fcfa:+p.price_fcfa,change_pct:+p.change_pct}));
function renderDash(){
  document.getElementById('dashBody').innerHTML = DASH.map(p => `
    <tr><td><strong>${esc(p.name)}</strong> <span class="muted3">/${esc(p.unit)}</span></td>
    <td class="num price-cell" data-pid="${p.id}">${fmtNum(p.price_fcfa)} FCFA</td>
    <td class="num">${fmtChg(p.change_pct)}</td></tr>`).join('');
}
async function tickDash(){
  try{
    const d = await api('/api/prices.php?tick=1');
    const byId={}; d.prices.forEach(p=>byId[p.id]=p);
    const oldVals={}; DASH.forEach(p=>oldVals[p.id]=p.price_fcfa);
    DASH = DASH.map(p => byId[p.id] ? {...p,price_fcfa:+byId[p.id].price_fcfa,change_pct:+byId[p.id].change_pct} : p);
    renderDash();
    DASH.forEach(p => {
      if(oldVals[p.id]!==undefined && p.price_fcfa!==oldVals[p.id]){
        const c=document.querySelector(`#dashBody .price-cell[data-pid="${p.id}"]`);
        flash(c, p.price_fcfa>oldVals[p.id]?'up':'dn');
      }
    });
  }catch(_){}
}
renderDash(); setInterval(tickDash,5000);

const ru = document.getElementById('runUpdate');
if(ru) ru.addEventListener('click', async () => {
  ru.disabled = true;
  try{ const d = await api('/api/simulate.php',{method:'POST'}); toast(d.message,'ok'); await tickDash(); }
  finally{ ru.disabled = false; }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
