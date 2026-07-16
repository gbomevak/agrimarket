<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/market_engine.php';

if (is_logged_in()) { header('Location: ' . u('dashboard.php')); exit; }

$pdo = db();
maybe_tick($pdo);
$prices = latest_prices($pdo);

$__page = 'home'; $__title = 'Home'; $__public = true;
require __DIR__ . '/includes/header.php';
?>
<div class="ticker">
  <div class="ticker-track">
    <?php for ($k = 0; $k < 2; $k++): foreach ($prices as $p):
      $up = $p['change_pct'] >= 0; ?>
      <span class="ticker-item">
        <span class="ticker-dot">●</span>
        <?= htmlspecialchars($p['name']) ?>
        <strong><?= fcfa_num($p['price_fcfa']) ?></strong> FCFA/<?= htmlspecialchars($p['unit']) ?>
        <span class="<?= $up ? 'clr-up' : 'clr-dn' ?>"><?= $up ? '▲' : '▼' ?> <?= ($up?'+':'').number_format($p['change_pct'],2) ?>%</span>
      </span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<section class="hero">
  <h1>Cameroon's Live <span class="gold">Agricultural</span> Market</h1>
  <p>Real-time commodity prices in FCFA, transparent farmer–trader negotiations,
     and a live trading floor — all in one place.</p>
  <div class="hero-cta">
    <a class="btn btn-gold" href="register.php">Get Started</a>
    <a class="btn btn-ghost" href="market.php">View Live Market</a>
  </div>
</section>

<div class="card">
  <div class="card-head"><h3>Market Preview</h3><a href="market.php" class="btn btn-sm btn-ghost">Full Market →</a></div>
  <div class="tbl-wrap">
    <table id="previewTbl">
      <thead><tr><th>Commodity</th><th>Category</th><th class="num">Price</th><th class="num">24h</th></tr></thead>
      <tbody>
      <?php foreach (array_slice($prices, 0, 8) as $p): $up = $p['change_pct'] >= 0; ?>
        <tr>
          <td><strong><?= htmlspecialchars($p['name']) ?></strong> <span class="muted3">/ <?= htmlspecialchars($p['unit']) ?></span></td>
          <td><span class="chip"><?= htmlspecialchars($p['category']) ?></span></td>
          <td class="num price-cell" data-pid="<?= $p['id'] ?>"><?= fcfa_num($p['price_fcfa']) ?> FCFA</td>
          <td class="num"><span class="<?= $up?'clr-up':'clr-dn' ?>"><?= $up?'▲':'▼' ?> <?= ($up?'+':'').number_format($p['change_pct'],2) ?>%</span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// live refresh of preview prices
async function refreshPreview(){
  try{
    const d = await api('/api/prices.php?tick=1');
    const byId = {}; d.prices.forEach(p => byId[p.id] = p);
    document.querySelectorAll('#previewTbl .price-cell').forEach(cell => {
      const p = byId[cell.dataset.pid]; if(!p) return;
      const old = parseInt(cell.textContent.replace(/\D/g,'')) || 0;
      cell.textContent = fmtNum(p.price_fcfa) + ' FCFA';
      if(p.price_fcfa !== old) flash(cell, p.price_fcfa > old ? 'up' : 'dn');
    });
  }catch(_){}
}
setInterval(refreshPreview, 5000);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
