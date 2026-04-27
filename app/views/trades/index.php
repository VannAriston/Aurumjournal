<div class="page-header">
  <div>
    <h1 class="page-title">Tous les trades</h1>
    <p class="page-sub mono"><?= $stats['total_trades'] ?> trades · Win rate <?= $stats['win_rate']??0 ?>% · P&L : <span class="<?= $stats['total_pnl']>=0?'up':'down' ?>"><?= $stats['total_pnl']>=0?'+':'' ?>$<?= number_format($stats['total_pnl'],2) ?></span></p>
  </div>
  <div style="display:flex;gap:10px;align-items:center">
    <a href="<?= APP_URL ?>/index.php/trades/export" class="btn-sm mono" title="Télécharger votre historique du mois" style="position:relative">↓ CSV</a>
    <a href="<?= APP_URL ?>/index.php/trades/create" class="btn-primary">+ NOUVEAU</a>
  </div>
</div>

<!-- Filtres avancés -->
<form method="GET" action="<?= APP_URL ?>/index.php/trades" class="adv-filters">
  <div class="adv-filters-grid">
    <div class="field">
      <label class="mono">RÉSULTAT</label>
      <select name="filter" class="mono">
        <option value="all" <?= $filter==='all'?'selected':'' ?>>Tous</option>
        <option value="win"  <?= $filter==='win'?'selected':'' ?>>WIN</option>
        <option value="loss" <?= $filter==='loss'?'selected':'' ?>>LOSS</option>
        <option value="be"   <?= $filter==='be'?'selected':'' ?>>B.E</option>
        <option value="slp"  <?= $filter==='slp'?'selected':'' ?>>SL en profit</option>
      </select>
    </div>
    <div class="field">
      <label class="mono">DIRECTION</label>
      <select name="direction" class="mono">
        <option value=""      <?= $dir===''?'selected':'' ?>>Toutes</option>
        <option value="LONG"  <?= $dir==='LONG'?'selected':'' ?>>↑ LONG</option>
        <option value="SHORT" <?= $dir==='SHORT'?'selected':'' ?>>↓ SHORT</option>
      </select>
    </div>
    <div class="field">
      <label class="mono">PAIRE</label>
      <select name="pair" class="mono">
        <option value="">Toutes</option>
        <?php foreach($usedPairs as $p): ?>
          <option value="<?= htmlspecialchars($p) ?>" <?= $pair===$p?'selected':'' ?>><?= htmlspecialchars($p) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label class="mono">DU</label>
      <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" class="mono"/>
    </div>
    <div class="field">
      <label class="mono">AU</label>
      <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" class="mono"/>
    </div>
    <div class="field">
      <label class="mono">TRIER PAR</label>
      <select name="sort" class="mono">
        <option value="date" <?= $sort==='date'?'selected':'' ?>>Date</option>
        <option value="pnl"  <?= $sort==='pnl'?'selected':'' ?>>P&L</option>
        <option value="pair" <?= $sort==='pair'?'selected':'' ?>>Paire</option>
      </select>
    </div>
    <div class="field">
      <label class="mono">ORDRE</label>
      <select name="order" class="mono">
        <option value="DESC" <?= $order==='DESC'?'selected':'' ?>>↓ Desc</option>
        <option value="ASC"  <?= $order==='ASC'?'selected':'' ?>>↑ Asc</option>
      </select>
    </div>
  </div>
  <div style="display:flex;gap:8px;margin-top:10px">
    <button type="submit" class="btn-primary" style="font-size:12px;padding:8px 16px">🔍 FILTRER</button>
    <a href="<?= APP_URL ?>/index.php/trades" class="btn-sm mono">✕ Réinitialiser</a>
    <?php if($pair||$dateFrom||$dateTo||$dir||$filter!=='all'): ?>
      <span class="mono" style="font-size:11px;color:var(--gold);align-self:center">
        <?= count($trades) ?> résultat<?= count($trades)>1?'s':'' ?> trouvé<?= count($trades)>1?'s':'' ?>
      </span>
    <?php endif; ?>
  </div>
</form>

<div class="table-wrap"><div class="table-scroll">
  <div class="table-head mono" style="grid-template-columns:90px 90px 55px 70px 90px 75px 60px 1fr 44px 80px">
    <span>Date</span><span>Paire</span><span>Dir.</span><span>Résultat</span>
    <span>P&L</span><span>% Cap.</span><span>R:R</span><span>Setup</span>
    <span>📸</span><span>Actions</span>
  </div>
  <?php if(empty($trades)): ?>
    <div class="empty mono">Aucun trade trouvé avec ces filtres.</div>
  <?php else: foreach($trades as $t):
    $tp = $capital>0 ? round($t['pnl']/$capital*100,2) : 0; ?>
    <div class="table-row" style="grid-template-columns:90px 90px 55px 70px 90px 75px 60px 1fr 44px 80px">
      <span class="mono muted"><?= date('d/m/Y',strtotime($t['date'])) ?></span>
      <span class="mono bold"><?= htmlspecialchars($t['pair']) ?></span>
      <span class="mono <?= $t['direction']==='LONG'?'up':'down' ?>"><?= $t['direction'] ?></span>
      <span><span class="tag tag--<?= $t['result'] ?>"><?= $t['result']==="slp"?"SL PROFIT":strtoupper($t['result']) ?></span></span>
      <span class="mono <?= $t['pnl']>0?'up':($t['pnl']<0?'down':'neutral') ?>"><?= $t['pnl']>=0?'+':'' ?>$<?= number_format($t['pnl'],2) ?></span>
      <span class="mono <?= $tp>0?'up':($tp<0?'down':'neutral') ?>"><?= $tp>=0?'+':'' ?><?= $tp ?>%</span>
      <span class="mono muted"><?= htmlspecialchars($t['rr']?:'—') ?></span>
      <span class="mono muted truncate" title="<?= htmlspecialchars($t['note']??'') ?>"><?= htmlspecialchars($t['setup']?:($t['note']?:'—')) ?></span>
      <span>
        <?php if(!empty($t['screenshot'])): ?>
          <img src="<?= APP_URL ?>/index.php/trades/screenshot?file=<?= urlencode($t['screenshot']) ?>"
               class="trade-sc-thumb" alt="capture"
               onclick="openModal('<?= APP_URL ?>/index.php/trades/screenshot?file=<?= urlencode($t['screenshot']) ?>')"/>
        <?php else: ?>
          <span class="mono muted" style="font-size:16px">—</span>
        <?php endif; ?>
      </span>
      <span style="display:flex;gap:4px">
        <a href="<?= APP_URL ?>/index.php/trades/edit?id=<?= $t['id'] ?>" class="btn-icon">✎</a>
        <a href="<?= APP_URL ?>/index.php/trades/delete?id=<?= $t['id'] ?>" class="btn-icon btn-icon--del"
           onclick="return confirm('Supprimer ce trade ?')">✕</a>
      </span>
    </div>
  <?php endforeach; endif; ?>
</div></div>

<!-- Modal image -->
<div id="sc-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.88);
  z-index:999;align-items:center;justify-content:center;cursor:zoom-out"
  onclick="this.style.display='none'">
  <img id="sc-modal-img" src="" style="max-width:92vw;max-height:92vh;border-radius:10px;object-fit:contain"/>
</div>
<script>
function openModal(src){document.getElementById('sc-modal-img').src=src;document.getElementById('sc-modal').style.display='flex';}
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.getElementById('sc-modal').style.display='none';});
</script>
