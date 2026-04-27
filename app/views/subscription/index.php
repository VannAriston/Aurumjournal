<?php
$sub    = $access['sub'];
$status = $access['status'];
$statusLabels = [
    'active'  => ['label'=>'✅ Actif',              'color'=>'up'],
    'grace'   => ['label'=>'⚠️ Période de grâce',  'color'=>'gold'],
    'expired' => ['label'=>'❌ Expiré',             'color'=>'down'],
    'free'    => ['label'=>'🎁 Accès gratuit',      'color'=>'up'],
    'none'    => ['label'=>'❌ Aucun abonnement',   'color'=>'down'],
];
$sl = $statusLabels[$status] ?? $statusLabels['none'];
$planLabels = ['monthly'=>'Mensuel','annual'=>'Annuel','free'=>'Gratuit (Admin)'];
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Mon abonnement</h1>
    <p class="page-sub mono">Gérer ton accès et voir l'historique des paiements</p>
  </div>
  <?php if(!$access['access']): ?>
    <a href="<?= APP_URL ?>/index.php/pricing" class="btn-primary">S'abonner</a>
  <?php endif; ?>
</div>

<!-- Statut actuel -->
<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px">
  <div class="kpi-card">
    <div class="kpi-label mono">STATUT</div>
    <div class="kpi-val <?= $sl['color'] ?>" style="font-size:18px"><?= $sl['label'] ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">PLAN</div>
    <div class="kpi-val" style="font-size:18px"><?= $planLabels[$sub['plan']??'monthly']??'—' ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">EXPIRE LE</div>
    <div class="kpi-val" style="font-size:18px">
      <?php if($sub && $sub['free_access']): ?>
        <span class="gold">Illimité</span>
      <?php elseif($sub && $sub['expires_at']): ?>
        <?= date('d/m/Y', strtotime($sub['expires_at'])) ?>
      <?php else: ?>
        —
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Bannière grâce -->
<?php if($status === 'grace'): ?>
  <div class="flash flash--error mono" style="margin-bottom:20px">
    ⚠️ Ton abonnement a expiré. Tu es en période de grâce jusqu'au
    <strong><?= date('d/m/Y à H:i', strtotime($sub['grace_until'])) ?></strong>.
    <a href="<?= APP_URL ?>/index.php/pricing" style="color:var(--gold);margin-left:8px">→ Renouveler maintenant</a>
  </div>
<?php endif; ?>

<!-- Renouveler -->
<?php if(in_array($status, ['active','grace','expired'])): ?>
  <div class="form-card" style="margin-bottom:24px">
    <div class="form-title mono">RENOUVELER / CHANGER DE PLAN</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <?php foreach(['monthly'=>['10€/mois','Mensuel'],'annual'=>['100€/an','Annuel — 2 mois offerts']] as $plan=>[$price,$label]): ?>
        <div style="background:var(--surface2);border:1px solid var(--border2);border-radius:10px;padding:16px">
          <div style="font-weight:700;margin-bottom:4px"><?= $label ?></div>
          <div class="mono gold" style="font-size:18px;margin-bottom:12px"><?= $price ?></div>
          <div style="display:flex;flex-direction:column;gap:6px">
            <form action="<?= APP_URL ?>/index.php/subscription/stripe" method="POST">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
              <input type="hidden" name="plan" value="<?= $plan ?>"/>
              <button type="submit" class="btn-sm mono" style="width:100%;text-align:center">💳 Carte</button>
            </form>
            <form action="<?= APP_URL ?>/index.php/subscription/paypal" method="POST">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
              <input type="hidden" name="plan" value="<?= $plan ?>"/>
              <button type="submit" style="width:100%;background:#0070ba;color:#fff;font-family:'DM Mono',monospace;
                font-size:11px;border:none;padding:8px;border-radius:8px;cursor:pointer">🅿 PayPal</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Historique paiements -->
<?php if(!empty($history)): ?>
  <div class="section-header"><span class="section-title mono">HISTORIQUE DES PAIEMENTS</span></div>
  <div class="table-wrap">
    <div class="table-head mono" style="grid-template-columns:120px 100px 90px 120px 1fr">
      <span>Date</span><span>Plan</span><span>Montant</span><span>Méthode</span><span>Statut</span>
    </div>
    <?php foreach($history as $p): ?>
      <div class="table-row" style="grid-template-columns:120px 100px 90px 120px 1fr">
        <span class="mono muted"><?= date('d/m/Y H:i',strtotime($p['created_at'])) ?></span>
        <span class="mono"><?= $p['plan']==='annual'?'Annuel':'Mensuel' ?></span>
        <span class="mono up"><?= number_format($p['amount'],2) ?>€</span>
        <span class="mono"><?= ucfirst($p['payment_method']) ?></span>
        <span><span class="tag <?= $p['status']==='completed'?'tag--win':'tag--loss' ?>"><?= strtoupper($p['status']) ?></span></span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
