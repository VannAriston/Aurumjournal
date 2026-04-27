<?php
$pendingReqs  = array_filter($requests, fn($r) => $r['status']==='pending');
$approvedReqs = array_filter($requests, fn($r) => $r['status']==='approved');
$rejectedReqs = array_filter($requests, fn($r) => $r['status']==='rejected');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Administration</h1>
    <p class="page-sub mono">Gestion des utilisateurs et des accès</p>
  </div>
  <?php if($pendingCount > 0): ?>
    <div class="mono" style="background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.3);
      color:var(--red);padding:8px 16px;border-radius:8px;font-size:12px">
      ⚠️ <?= $pendingCount ?> demande<?= $pendingCount>1?'s':'' ?> en attente
    </div>
  <?php endif; ?>
</div>

<!-- Stats globales -->
<div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
  <div class="kpi-card">
    <div class="kpi-label mono">UTILISATEURS</div>
    <div class="kpi-val gold"><?= $globalStats['total_users']??0 ?></div>
    <div class="kpi-sub mono">comptes actifs</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">TRADES TOTAL</div>
    <div class="kpi-val"><?= $globalStats['total_trades']??0 ?></div>
    <div class="kpi-sub mono">sur la plateforme</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">DEMANDES</div>
    <div class="kpi-val <?= $pendingCount>0?'down':'up' ?>"><?= count($requests) ?></div>
    <div class="kpi-sub mono"><?= $pendingCount ?> en attente</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">P&L GLOBAL</div>
    <div class="kpi-val <?= ($globalStats['total_pnl']??0)>=0?'up':'down' ?>">
      <?= ($globalStats['total_pnl']??0)>=0?'+':'' ?>$<?= number_format($globalStats['total_pnl']??0,2) ?>
    </div>
    <div class="kpi-sub mono">cumulé</div>
  </div>
</div>

<!-- ── DEMANDES D'INSCRIPTION ── -->
<?php if(!empty($pendingReqs)): ?>
<div class="section-header" style="margin-bottom:12px">
  <span class="section-title mono" style="color:var(--red)">⏳ DEMANDES EN ATTENTE</span>
</div>
<div class="table-wrap" style="margin-bottom:20px">
  <div class="table-head mono" style="grid-template-columns:140px 200px 1fr 120px 160px">
    <span>Pseudo</span><span>Email</span><span>Message</span><span>Date</span><span>Actions</span>
  </div>
  <?php foreach($pendingReqs as $req): ?>
    <div class="table-row" style="grid-template-columns:140px 200px 1fr 120px 160px;align-items:start;padding:14px 18px">
      <span class="mono bold"><?= htmlspecialchars($req['username']) ?></span>
      <span class="mono muted" style="font-size:11px"><?= htmlspecialchars($req['email']) ?></span>
      <span class="mono muted" style="font-size:11px;line-height:1.5"><?= htmlspecialchars($req['message']?:'—') ?></span>
      <span class="mono muted" style="font-size:11px"><?= date('d/m/Y H:i',strtotime($req['created_at'])) ?></span>
      <span style="display:flex;flex-direction:column;gap:6px">
        <!-- Approuver -->
        <form action="<?= APP_URL ?>/index.php/admin/approve" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="request_id" value="<?= $req['id'] ?>"/>
          <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 12px;width:100%"
                  onclick="return confirm('Approuver et générer un code pour <?= htmlspecialchars($req['username']) ?> ?')">
            ✓ Approuver
          </button>
        </form>
        <!-- Rejeter -->
        <form action="<?= APP_URL ?>/index.php/admin/reject" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="request_id" value="<?= $req['id'] ?>"/>
          <button type="submit" class="btn-icon btn-icon--del mono" style="font-size:11px;padding:6px 12px;width:100%"
                  onclick="return confirm('Rejeter la demande de <?= htmlspecialchars($req['username']) ?> ?')">
            ✕ Rejeter
          </button>
        </form>
      </span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Demandes approuvées (codes générés) -->
<?php if(!empty($approvedReqs)): ?>
<div class="section-header" style="margin-bottom:12px">
  <span class="section-title mono" style="color:var(--green)">✓ CODES ENVOYÉS</span>
</div>
<div class="table-wrap" style="margin-bottom:20px">
  <div class="table-head mono" style="grid-template-columns:130px 1fr 130px 80px 100px 60px">
    <span>Pseudo</span><span>Email</span><span>Code</span><span>Statut</span><span>Expire le</span><span>Action</span>
  </div>
  <?php foreach($approvedReqs as $req): ?>
    <div class="table-row" style="grid-template-columns:130px 1fr 130px 80px 100px 60px">
      <span class="mono bold"><?= htmlspecialchars($req['username']) ?></span>
      <span class="mono muted truncate" style="font-size:11px;display:block" title="<?= htmlspecialchars($req['email']) ?>"><?= htmlspecialchars($req['email']) ?></span>
      <span class="mono" style="letter-spacing:2px;font-size:12px;color:var(--gold)">
        <?= htmlspecialchars($req['code']??'—') ?>
        <?php if($req['code']): ?>
          <button onclick="navigator.clipboard.writeText('<?= $req['code'] ?>');this.textContent='✓ Copié!';setTimeout(()=>this.textContent='📋',1500)"
                  style="background:none;border:none;cursor:pointer;color:var(--muted2);font-size:11px;margin-left:4px">📋</button>
        <?php endif; ?>
      </span>
      <span>
        <span class="tag <?= $req['used']?'tag--be':'tag--win' ?>">
          <?= $req['used']?'UTILISÉ':'VALIDE' ?>
        </span>
      </span>
      <span class="mono muted" style="font-size:11px">
        <?= $req['expires_at']?date('d/m/Y',strtotime($req['expires_at'])):'—' ?>
      </span>
      <span>
        <form action="<?= APP_URL ?>/index.php/admin/request/delete" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="request_id" value="<?= $req['id'] ?>"/>
          <button type="submit" class="btn-icon btn-icon--del" onclick="return confirm('Supprimer ?')">✕</button>
        </form>
      </span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>


<!-- ── ABONNEMENTS ── -->
<div class="section-header" style="margin-bottom:12px;margin-top:8px">
  <span class="section-title mono">ABONNEMENTS</span>
</div>
<?php
$subM = new SubscriptionModel();
$subs = $subM->getAllSubscriptions();
$rev  = $subM->getRevenueStats();
?>
<div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px">
  <div class="kpi-card">
    <div class="kpi-label mono">REVENUS TOTAL</div>
    <div class="kpi-val gold"><?= number_format($rev['total_revenue']??0,2) ?>€</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">UTILISATEURS PAYANTS</div>
    <div class="kpi-val up"><?= $rev['paying_users']??0 ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">MENSUEL</div>
    <div class="kpi-val"><?= number_format($rev['monthly_revenue']??0,2) ?>€</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">ANNUEL</div>
    <div class="kpi-val"><?= number_format($rev['annual_revenue']??0,2) ?>€</div>
  </div>
</div>

<!-- ── UTILISATEURS ── -->
<div class="section-header" style="margin-bottom:12px">
  <span class="section-title mono">UTILISATEURS ACTIFS</span>
</div>
<div class="table-wrap" style="margin-bottom:24px">
  <div class="table-head mono" style="grid-template-columns:40px 150px 170px 60px 130px 70px 70px 1fr">
    <span>ID</span><span>Pseudo</span><span>Email</span><span>Rôle</span>
    <span>Abonnement</span><span>Trades</span><span>P&L</span><span>Actions</span>
  </div>
  <?php if(empty($users)): ?>
    <div class="empty mono">Aucun utilisateur.</div>
  <?php else: foreach($users as $u):
    $uSub     = (new SubscriptionModel())->getByUser($u['id']);
    $hasFree  = $uSub && $uSub['free_access'];
    $freeDays = ($hasFree && !empty($uSub['free_granted_at']))
                  ? (int)floor((time() - strtotime($uSub['free_granted_at'])) / 86400) : null;
    $hasActive = $uSub && !$hasFree && $uSub['status']==='active' && strtotime($uSub['expires_at']) > time();
    $trialEnds = !empty($u['trial_ends_at']) ? $u['trial_ends_at'] : null;
    $inTrial   = $trialEnds && strtotime($trialEnds) > time();
    $trialLeft = $inTrial ? ceil((strtotime($trialEnds) - time()) / 86400) : 0;
  ?>
    <div class="table-row" style="grid-template-columns:40px 150px 170px 60px 130px 70px 70px 1fr;align-items:start">
      <span class="mono muted"><?= $u['id'] ?></span>
      <span class="mono bold" style="display:flex;flex-direction:column;gap:2px">
        <?= htmlspecialchars($u['username']) ?>
        <?php if($u['id']==$_SESSION['user_id']): ?>
          <span class="mono muted" style="font-size:9px">(moi)</span>
        <?php endif; ?>
        <?php if($hasFree && $freeDays !== null): ?>
          <span class="mono" style="font-size:9px;color:<?= $freeDays>=30?'var(--red)':'var(--gold)' ?>">
            🎁 <?= $freeDays ?>j gratuit<?= $freeDays>=30?' ⚠️':'' ?>
          </span>
        <?php endif; ?>
      </span>
      <span class="mono muted" style="font-size:11px"><?= htmlspecialchars($u['email']) ?></span>
      <span><span class="tag <?= $u['role']==='admin'?'tag--win':'tag--be' ?>"><?= $u['role']==='admin'?'👑':'👤' ?></span></span>
      <span style="display:flex;flex-direction:column;gap:3px">
        <?php if($hasFree): ?>
          <span class="tag tag--slp" style="font-size:9px">🎁 GRATUIT</span>
        <?php elseif($hasActive): ?>
          <span class="tag tag--win" style="font-size:9px"><?= strtoupper($uSub['plan']==='annual'?'ANNUEL':'MENSUEL') ?></span>
          <span class="mono muted" style="font-size:9px">exp. <?= date('d/m/Y',strtotime($uSub['expires_at'])) ?></span>
        <?php elseif($inTrial): ?>
          <span class="tag tag--be" style="font-size:9px">ESSAI</span>
          <span class="mono muted" style="font-size:9px"><?= $trialLeft ?>j restant<?= $trialLeft>1?'s':'' ?></span>
        <?php else: ?>
          <span class="tag tag--loss" style="font-size:9px">EXPIRÉ</span>
        <?php endif; ?>
      </span>
      <span class="mono"><?= $u['trade_count'] ?></span>
      <span class="mono <?= $u['total_pnl']>=0?'up':'down' ?>"><?= $u['total_pnl']>=0?'+':'' ?>$<?= number_format($u['total_pnl'],2) ?></span>
      <span style="display:flex;gap:5px;flex-wrap:wrap">
        <?php
        // Récupérer le statut d'abonnement de cet utilisateur
        $uSub    = (new SubscriptionModel())->getByUser($u['id']);
        $hasFree = $uSub && $uSub['free_access'];
        ?>

        <!-- Bouton accès gratuit — disponible pour TOUS les utilisateurs -->
        <form action="<?= APP_URL ?>/index.php/admin/subscription/<?= $hasFree?'revoke':'grant' ?>" method="POST" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
          <button type="submit"
                  class="btn-icon mono"
                  style="font-size:10px;padding:4px 8px;<?= $hasFree?'color:var(--gold);border-color:rgba(201,168,76,.4)':'' ?>"
                  title="<?= $hasFree?'Révoquer l\'accès gratuit':'Offrir l\'accès gratuit' ?>"
                  onclick="return confirm('<?= $hasFree?'Révoquer l\'accès gratuit de ':'Offrir l\'accès gratuit à ' ?><?= htmlspecialchars($u['username']) ?> ?')">
            🎁 <?= $hasFree ? 'Gratuit ✓' : 'Gratuit' ?>
          </button>
        </form>

        <?php if($u['id']!=$_SESSION['user_id']): ?>
          <form action="<?= APP_URL ?>/index.php/admin/role" method="POST" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
            <input type="hidden" name="role" value="<?= $u['role']==='admin'?'user':'admin' ?>"/>
            <button type="submit" class="btn-icon mono" style="font-size:10px;padding:4px 8px"
                    onclick="return confirm('Changer le rôle ?')"><?= $u['role']==='admin'?'→ User':'→ Admin' ?></button>
          </form>
          <button class="btn-icon mono" style="font-size:10px;padding:4px 8px"
                  onclick="showReset(<?= $u['id'] ?>,'<?= htmlspecialchars($u['username']) ?>')">🔑</button>
          <form action="<?= APP_URL ?>/index.php/admin/delete" method="POST" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
            <button type="submit" class="btn-icon btn-icon--del" style="font-size:10px;padding:4px 8px"
                    onclick="return confirm('Supprimer définitivement ?')">✕</button>
          </form>
        <?php endif; ?>
      </span>
    </div>
  <?php endforeach; endif; ?>
</div>

<!-- Modal reset MDP -->
<div id="reset-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);
  z-index:999;align-items:center;justify-content:center">
  <div style="background:var(--surface);border:1px solid var(--border2);border-radius:14px;padding:28px;width:380px;max-width:90vw">
    <div class="mono" style="font-size:10px;letter-spacing:2px;color:var(--muted2);margin-bottom:16px">RÉINITIALISER MDP</div>
    <div class="mono bold" id="reset-name" style="margin-bottom:14px"></div>
    <form action="<?= APP_URL ?>/index.php/admin/reset-password" method="POST">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
      <input type="hidden" name="user_id" id="reset-uid"/>
      <div class="field">
        <label class="mono">NOUVEAU MOT DE PASSE</label>
        <input type="password" name="new_password" required minlength="8" placeholder="••••••••"/>
      </div>
      <div style="display:flex;gap:10px;margin-top:16px">
        <button type="submit" class="btn-primary">RÉINITIALISER</button>
        <button type="button" class="btn-sm mono" onclick="document.getElementById('reset-modal').style.display='none'">Annuler</button>
      </div>
    </form>
  </div>
</div>

<script>
function showReset(id,name){
  document.getElementById('reset-uid').value=id;
  document.getElementById('reset-name').textContent=name;
  document.getElementById('reset-modal').style.display='flex';
}
</script>
