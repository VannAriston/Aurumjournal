<?php
$pnl      = (float)($stats['total_pnl'] ?? 0);
$pct      = $capInit > 0 ? round($pnl / $capInit * 100, 2) : 0;
$fillPct  = min(max($pct/2+50,2),98);
$dist     = $distribution;
$goalFill = min(max((float)$progress, 0), 100);
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Dashboard</h1>
    <p class="page-sub mono">Bonjour, <?= htmlspecialchars($_SESSION['username']) ?></p>
  </div>
  <!-- Objectif mensuel en % -->
  <form action="<?= APP_URL ?>/index.php/auth/goal" method="POST" class="capital-form">
    <input type="hidden" name="_csrf" value="<?= $csrf_token ?? '' ?>"/>
    <div class="field" style="gap:3px">
      <label class="mono" style="font-size:9px;letter-spacing:1.5px;color:var(--muted2)">OBJECTIF MENSUEL (%)</label>
      <div style="display:flex;gap:6px">
        <input type="number" name="monthly_goal" value="<?= $goalPct ?>" min="0" max="999" step="0.1"
               class="mono capital-input-sm" placeholder="ex: 10"/>
        <button type="submit" class="btn-sm mono">OK</button>
      </div>
    </div>
  </form>
</div>

<!-- KPI -->
<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label mono">CAPITAL ACTUEL</div>
    <div class="kpi-val <?= $capital>=$capInit?'up':'down' ?>">$<?= number_format($capital,2) ?></div>
    <div class="kpi-sub mono"><?= $pct>=0?'+':'' ?><?= $pct ?>% depuis le départ · <a href="<?= APP_URL ?>/index.php/wallet" style="color:var(--gold);text-decoration:none">Gérer →</a></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">P&L TOTAL</div>
    <div class="kpi-val <?= $pnl>=0?'up':'down' ?>"><?= $pnl>=0?'+':'' ?>$<?= number_format($pnl,2) ?></div>
    <div class="kpi-sub mono">Sur <?= $stats['total_trades'] ?> trades</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">WIN RATE</div>
    <div class="kpi-val gold"><?= $stats['win_rate']??0 ?>%</div>
    <div class="kpi-sub mono"><?= $stats['wins'] ?>W · <?= $stats['losses'] ?>L · <?= $stats['bes'] ?>BE</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">GAIN MOYEN</div>
    <div class="kpi-val up">+$<?= number_format($stats['avg_win']??0,2) ?></div>
    <div class="kpi-sub mono">Meilleur : +$<?= number_format($stats['best_trade']??0,2) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">PERTE MOYENNE</div>
    <div class="kpi-val down">$<?= number_format($stats['avg_loss']??0,2) ?></div>
    <div class="kpi-sub mono">Pire : $<?= number_format($stats['worst_trade']??0,2) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">SÉRIE EN COURS</div>
    <div class="kpi-val <?= $streak['type']==='win'?'up':($streak['type']==='loss'?'down':'') ?>">
      <?= $streak['count']>0 ? $streak['count'].' '.strtoupper($streak['type']) : '—' ?>
    </div>
    <div class="kpi-sub mono"><?= $streak['count']>0?'consécutifs':'aucun trade' ?></div>
  </div>
</div>

<!-- Barre équité globale -->
<div class="eq-section">
  <div class="eq-meta-row">
    <span class="mono label-xs">PROGRESSION DU CAPITAL</span>
    <span class="mono <?= $pct>=0?'up':'down' ?>"><?= $pct>=0?'+':'' ?><?= $pct ?>% depuis le départ</span>
  </div>
  <div class="eq-track"><div class="eq-fill<?= $pnl<0?' neg':'' ?>" style="width:<?= $fillPct ?>%"></div></div>
</div>

<!-- Objectif du mois -->
<div class="eq-section goal-section">
  <div class="eq-meta-row">
    <span class="mono label-xs">OBJECTIF <?= date('F Y') ?> — <?= $goalPct ?>% du capital de début de mois</span>
    <span class="mono <?= $progressMsg['color'] ?>">
      <?= $monthlyPnl>=0?'+':'' ?>$<?= number_format($monthlyPnl,2) ?>
      <?php if($goalAmount>0): ?>
        / $<?= number_format($goalAmount,2) ?> (<?= $progress ?>%)
      <?php endif; ?>
    </span>
  </div>
  <?php if($goalAmount > 0): ?>
    <div class="eq-track">
      <div class="eq-fill<?= $monthlyPnl<0?' neg':'' ?>" style="width:<?= $goalFill ?>%"></div>
    </div>
    <div class="goal-msg mono <?= $progressMsg['color'] ?>"><?= htmlspecialchars($progressMsg['text']) ?></div>
  <?php else: ?>
    <div class="goal-msg mono muted">Définis un objectif mensuel en % ci-dessus pour suivre ta progression.</div>
  <?php endif; ?>
  <div style="margin-top:6px">
    <a href="<?= APP_URL ?>/index.php/calendar" class="mono label-xs" style="color:var(--gold);text-decoration:none">→ Voir le calendrier mensuel</a>
  </div>
</div>

<!-- Graphiques -->
<div class="charts-grid charts-grid-3">
  <div class="chart-card">
    <div class="chart-title mono">ÉQUITÉ CUMULÉE ($)</div>
    <canvas id="equityChart"></canvas>
  </div>
  <div class="chart-card">
    <div class="chart-title mono">P&L MENSUEL ($)</div>
    <canvas id="monthlyChart"></canvas>
  </div>
  <div class="chart-card chart-card--sm">
    <div class="chart-title mono">RÉPARTITION</div>
    <canvas id="distChart"></canvas>
    <div class="dist-legend mono" style="margin-top:10px;font-size:12px;text-align:center">
      <span class="up"><?= (int)$dist['wins'] ?>W</span> ·
      <span class="down"><?= (int)$dist['losses'] ?>L</span> ·
      <span class="neutral"><?= (int)$dist['bes'] ?>BE</span>
    </div>
  </div>
</div>

<!-- Trades récents -->
<div class="section-header">
  <span class="section-title mono">TRADES RÉCENTS</span>
  <a href="<?= APP_URL ?>/index.php/trades/create" class="btn-primary">+ NOUVEAU TRADE</a>
</div>
<div class="table-wrap">
  <div class="table-head mono">
    <span>Date</span><span>Paire</span><span>Dir.</span><span>Résultat</span>
    <span>P&L</span><span>% Cap.</span><span>R:R</span><span>Setup</span>
  </div>
  <?php if(empty($recentTrades)): ?>
    <div class="empty mono">Aucun trade — <a href="<?= APP_URL ?>/index.php/trades/create">Ajouter le premier</a></div>
  <?php else: foreach($recentTrades as $t):
    $tp = $capital>0 ? round($t['pnl']/$capital*100,2) : 0; ?>
    <div class="table-row">
      <span class="mono muted"><?= date('d/m/Y',strtotime($t['date'])) ?></span>
      <span class="mono bold"><?= htmlspecialchars($t['pair']) ?></span>
      <span class="mono <?= $t['direction']==='LONG'?'up':'down' ?>"><?= $t['direction'] ?></span>
      <span><span class="tag tag--<?= $t['result'] ?>"><?= $t['result']==="slp" ? "SL PROFIT" : strtoupper($t['result']) ?></span></span>
      <span class="mono <?= $t['pnl']>0?'up':($t['pnl']<0?'down':'neutral') ?>"><?= $t['pnl']>=0?'+':'' ?>$<?= number_format($t['pnl'],2) ?></span>
      <span class="mono <?= $tp>0?'up':($tp<0?'down':'neutral') ?>"><?= $tp>=0?'+':'' ?><?= $tp ?>%</span>
      <span class="mono muted"><?= htmlspecialchars($t['rr']?:'—') ?></span>
      <span class="mono muted truncate"><?= htmlspecialchars($t['setup']?:'—') ?></span>
    </div>
  <?php endforeach; endif; ?>
</div>

<script>
const equityData  = <?= json_encode($equity) ?>;
const monthlyData = <?= json_encode($monthly) ?>;
const distData    = {wins:<?= (int)$dist['wins'] ?>,losses:<?= (int)$dist['losses'] ?>,bes:<?= (int)$dist['bes'] ?>};
const capital     = <?= (float)$capInit ?>;
</script>
