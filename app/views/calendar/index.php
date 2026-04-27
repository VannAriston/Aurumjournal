<?php
$monthNames  = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$firstDay    = (int)date('N', mktime(0,0,0,$month,1,$year));
$prevM = $month-1 <= 0 ? 12 : $month-1;  $prevY = $month-1 <= 0 ? $year-1 : $year;
$nextM = $month+1 > 12 ? 1  : $month+1;  $nextY = $month+1 > 12 ? $year+1 : $year;
$goalFill       = min(max((float)$progress, 0), 100);
$goalColor      = $progress >= 100 ? 'up' : ($progress >= 50 ? 'gold' : ($monthPnl < 0 ? 'down' : 'muted2'));
$remaining      = $goalAmount > 0 ? max(0, $goalAmount - $monthPnl) : 0;
$isCurrentMonth = ($year == date('Y') && $month == date('n'));
$daysLeft       = $isCurrentMonth ? (int)date('t') - (int)date('j') : 0;
$dailyNeeded    = ($daysLeft > 0 && $remaining > 0) ? round($remaining / $daysLeft, 2) : 0;

// Données pour le mini graphique (P&L cumulé jour par jour)
$cumul = 0; $chartLabels = []; $chartData = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $dk = sprintf('%04d-%02d-%02d', $year, $month, $d);
    if (isset($byDate[$dk])) { $cumul += $byDate[$dk]['day_pnl']; }
    $chartLabels[] = $d;
    $chartData[]   = round($cumul, 2);
}
?>

<!-- Header -->
<div class="cal-page-header">
  <div class="cal-nav">
    <a href="?year=<?= $prevY ?>&month=<?= $prevM ?>" class="cal-nav-btn">‹</a>
    <div class="cal-nav-title">
      <span class="cal-month-name"><?= $monthNames[$month] ?> <?= $year ?></span>
    </div>
    <a href="?year=<?= $nextY ?>&month=<?= $nextM ?>" class="cal-nav-btn">›</a>
  </div>
  <?php if(!$isCurrentMonth): ?>
    <a href="?year=<?= date('Y') ?>&month=<?= date('n') ?>" class="btn-sm mono" style="font-size:11px">Aujourd'hui</a>
  <?php endif; ?>
</div>

<!-- Layout 2 colonnes : calendrier | panneau droit -->
<div class="cal-layout">

  <!-- ── COLONNE GAUCHE : Calendrier ── -->
  <div class="cal-left">
    <div class="cal-grid-wrap">
      <!-- Jours semaine -->
      <div class="cal-week-header">
        <?php foreach(['L','M','M','J','V','S','D'] as $d): ?>
          <div class="cwh mono"><?= $d ?></div>
        <?php endforeach; ?>
      </div>
      <!-- Jours du mois -->
      <div class="cal-grid-body">
        <?php for($i=1;$i<$firstDay;$i++): ?><div class="cday cday--empty"></div><?php endfor; ?>
        <?php for($day=1;$day<=$daysInMonth;$day++):
          $dk   = sprintf('%04d-%02d-%02d',$year,$month,$day);
          $data = $byDate[$dk] ?? null;
          $isToday  = $dk === date('Y-m-d');
          $isWknd   = in_array(date('N',strtotime($dk)),[6,7]);
          $cls = 'cday';
          if ($isToday) $cls .= ' cday--today';
          if ($isWknd)  $cls .= ' cday--wknd';
          if ($data) {
            if ($data['slps'] > 0 && $data['wins'] == 0 && $data['losses'] == 0 && $data['bes'] == 0) {
                $cls .= ' cday--slp'; // Journée 100% SL en profit
            } else {
                $cls .= $data['day_pnl']>0?' cday--win':($data['day_pnl']<0?' cday--loss':' cday--be');
            }
          }
        ?>
          <div class="<?= $cls ?>">
            <span class="cday-num mono"><?= $day ?></span>
            <?php if($data): ?>
              <span class="cday-pnl mono <?= $data['day_pnl']>=0?'up':'down' ?>">
                <?= $data['day_pnl']>=0?'+':'' ?><?= number_format($data['day_pnl'],0) ?>
              </span>
              <span class="cday-res mono">
                <?php if($data['wins'])  echo '<span class="up">'.$data['wins'].'W</span>'; ?>
                <?php if($data['losses'])echo '<span class="down">'.$data['losses'].'L</span>'; ?>
                <?php if($data['bes'])   echo '<span class="neutral">'.$data['bes'].'B</span>'; ?>
                <?php if($data['slps'])  echo '<span style="color:var(--gold)">'.$data['slps'].'S</span>'; ?>
              </span>
            <?php endif; ?>
          </div>
        <?php endfor; ?>
        <?php $lastDay=(int)date('N',mktime(0,0,0,$month,$daysInMonth,$year));
        for($i=$lastDay;$i<7;$i++): ?><div class="cday cday--empty"></div><?php endfor; ?>
      </div>
    </div>

    <!-- Légende compacte -->
    <div class="cal-legend-compact mono">
      <span><span class="cleg cleg--win"></span>Gain</span>
      <span><span class="cleg cleg--loss"></span>Perte</span>
      <span><span class="cleg cleg--be"></span>B.E</span>
      <span><span class="cleg cleg--slp"></span>SL Profit</span>
      <span><span class="cleg cleg--today"></span>Auj.</span>
    </div>
  </div>

  <!-- ── COLONNE DROITE : Stats + Objectif + Graphique ── -->
  <div class="cal-right">

    <!-- Stats compactes -->
    <div class="cal-mini-stats">
      <div class="cms">
        <div class="cms-label mono">P&L MOIS</div>
        <div class="cms-val <?= $monthPnl>=0?'up':'down' ?>"><?= $monthPnl>=0?'+':'' ?>$<?= number_format($monthPnl,2) ?></div>
      </div>
      <div class="cms">
        <div class="cms-label mono">TRADES</div>
        <div class="cms-val"><?= $monthStats['total'] ?></div>
      </div>
      <div class="cms">
        <div class="cms-label mono">WIN RATE</div>
        <div class="cms-val gold"><?= $monthStats['win_rate'] ?? 0 ?>%</div>
      </div>
      <div class="cms">
        <div class="cms-label mono">W/L/BE</div>
        <div class="cms-val" style="font-size:14px">
          <span class="up"><?= $monthStats['wins'] ?></span>·<span class="down"><?= $monthStats['losses'] ?></span>·<span class="neutral"><?= $monthStats['bes'] ?></span>
        </div>
      </div>
    </div>

    <!-- Objectif -->
    <div class="cal-goal-panel">
      <div class="cgp-header">
        <span class="cgp-title mono">OBJECTIF DU MOIS</span>
        <?php if($goalPct > 0): ?>
          <span class="mono gold" style="font-size:11px"><?= $goalPct ?>% · cap. $<?= number_format($startCapital,2) ?></span>
        <?php endif; ?>
      </div>

      <?php if($goalAmount > 0): ?>
        <div class="cgp-amounts">
          <span class="<?= $goalColor ?>"><?= $monthPnl>=0?'+':'' ?>$<?= number_format($monthPnl,2) ?></span>
          <span class="muted mono" style="font-size:12px">/ $<?= number_format($goalAmount,2) ?></span>
        </div>

        <!-- Barre objectif -->
        <div class="cgp-bar-wrap">
          <div class="cgp-bar">
            <div class="cgp-fill <?= $monthPnl<0?'neg':'' ?>" style="width:<?= $goalFill ?>%"></div>
          </div>
          <span class="mono <?= $goalColor ?>" style="font-size:11px;min-width:36px;text-align:right"><?= $progress ?>%</span>
        </div>

        <!-- Message -->
        <div class="cgp-msg mono">
          <?php if($progress>=100): echo '<span class="up">🎯 Objectif atteint !</span>';
          elseif($monthPnl<0):     echo '<span class="down">⚠️ En négatif — encore $'.number_format($goalAmount-$monthPnl,2).' à rattraper.</span>';
          elseif($progress>=75):   echo '<span class="up">💪 Plus que $'.number_format($remaining,2).' !</span>';
          elseif($progress>=50):   echo '<span class="gold">📈 À mi-chemin — $'.number_format($remaining,2).' restants.</span>';
          elseif($progress>=25):   echo '<span class="gold">⚡ En route — $'.number_format($remaining,2).' à gagner.</span>';
          else:                    echo '<span class="muted">🚀 Cible : $'.number_format($goalAmount,2).'</span>'; endif; ?>
        </div>

        <?php if($isCurrentMonth && $dailyNeeded > 0): ?>
          <div class="cgp-daily mono">
            <?= $daysLeft ?> jour<?= $daysLeft>1?'s':'' ?> restant<?= $daysLeft>1?'s':'' ?> ·
            <span class="gold">+$<?= number_format($dailyNeeded,2) ?>/jour nécessaire</span>
          </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="mono muted" style="font-size:12px;padding:8px 0">
          Définis un objectif en % sur le dashboard.
        </div>
      <?php endif; ?>
    </div>

    <!-- Graphique P&L cumulé du mois -->
    <div class="cal-chart-panel">
      <div class="mono" style="font-size:9px;letter-spacing:2px;color:var(--muted2);margin-bottom:10px">P&L CUMULÉ DU MOIS</div>
      <canvas id="monthCumChart" height="130"></canvas>
    </div>

  </div>
</div>

<script>
const cumLabels = <?= json_encode($chartLabels) ?>;
const cumData   = <?= json_encode($chartData) ?>;
const goalAmt   = <?= (float)$goalAmount ?>;

document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;
  const ctx   = document.getElementById('monthCumChart');
  if (!ctx)   return;

  const last  = cumData[cumData.length - 1] ?? 0;
  const color = last >= 0 ? '#3ecf8e' : '#f87171';
  const GRID  = 'rgba(255,255,255,0.05)';

  const datasets = [{
    data: cumData,
    borderColor: color,
    borderWidth: 2,
    pointRadius: cumData.length > 20 ? 0 : 3,
    pointBackgroundColor: color,
    pointHoverRadius: 5,
    tension: 0.3,
    fill: true,
    backgroundColor: (c) => {
      const g = c.chart.ctx.createLinearGradient(0,0,0,c.chart.height);
      g.addColorStop(0, color+'44'); g.addColorStop(1, color+'00'); return g;
    },
  }];

  // Ligne objectif
  if (goalAmt > 0) {
    datasets.push({
      data: cumLabels.map(() => goalAmt),
      borderColor: '#c9a84c',
      borderWidth: 1,
      borderDash: [4,4],
      pointRadius: 0,
      fill: false,
    });
  }

  new Chart(ctx, {
    type: 'line',
    data: { labels: cumLabels, datasets },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#18181b',
          borderColor: 'rgba(255,255,255,0.1)',
          borderWidth: 1,
          padding: 8,
          callbacks: { label: c => ' ' + (c.parsed.y>=0?'+':'') + '$' + c.parsed.y.toFixed(2) }
        }
      },
      scales: {
        x: { grid:{color:GRID}, ticks:{ maxTicksLimit:10, font:{size:10} } },
        y: { grid:{color:GRID}, ticks:{ callback: v=>(v>=0?'+':'')+'$'+v.toFixed(0), font:{size:10} } }
      }
    }
  });
});
</script>
