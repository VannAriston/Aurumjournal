<div class="page-header">
  <div>
    <h1 class="page-title">Portefeuille</h1>
    <p class="page-sub mono">Suivi du capital, dépôts et retraits</p>
  </div>
</div>

<!-- KPI Capital -->
<div class="wallet-kpi">
  <div class="kpi-card">
    <div class="kpi-label mono">CAPITAL INITIAL</div>
    <div class="kpi-val gold">$<?= number_format($capitalInitial,2) ?></div>
    <div class="kpi-sub mono">Mise de départ</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">DÉPÔTS / RETRAITS</div>
    <div class="kpi-val <?= $netTx>=0?'up':'down' ?>"><?= $netTx>=0?'+':'' ?>$<?= number_format($netTx,2) ?></div>
    <div class="kpi-sub mono">Net transactions</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">P&L TRADES</div>
    <div class="kpi-val <?= $totalPnl>=0?'up':'down' ?>"><?= $totalPnl>=0?'+':'' ?>$<?= number_format($totalPnl,2) ?></div>
    <div class="kpi-sub mono">Gains / Pertes</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label mono">CAPITAL ACTUEL</div>
    <div class="kpi-val <?= $currentCapital>=$capitalInitial?'up':'down' ?>">$<?= number_format($currentCapital,2) ?></div>
    <div class="kpi-sub mono">= Initial + TX + P&L</div>
  </div>
</div>

<!-- Définir capital initial -->
<div class="form-card" style="margin-bottom:20px">
  <div class="form-title mono">DÉFINIR LE CAPITAL INITIAL</div>
  <p class="mono muted" style="font-size:11px;margin-bottom:12px">
    Le capital initial est votre mise de départ (avant tout trade ou transaction). Le capital actuel est calculé automatiquement.
  </p>
  <form action="<?= APP_URL ?>/index.php/wallet/initial" method="POST">
    <input type="hidden" name="_csrf" value="<?= $csrf_token ?? '' ?>" style="display:flex;gap:10px;align-items:flex-end">
    <div class="field">
      <label class="mono">CAPITAL INITIAL ($)</label>
      <input type="number" name="capital_initial" value="<?= $capitalInitial ?>" min="1" step="0.01" style="width:200px"/>
    </div>
    <button type="submit" class="btn-primary">METTRE À JOUR</button>
  </form>
</div>

<!-- Ajouter transaction -->
<div class="form-card" style="margin-bottom:20px">
  <div class="form-title mono">NOUVELLE TRANSACTION</div>
  <form action="<?= APP_URL ?>/index.php/wallet/store" method="POST">
    <input type="hidden" name="_csrf" value="<?= $csrf_token ?? '' ?>"
    <div class="form-grid-2">
      <div class="field">
        <label class="mono">DATE</label>
        <input type="date" name="date" value="<?= date('Y-m-d') ?>" required/>
      </div>
      <div class="field">
        <label class="mono">TYPE</label>
        <select name="type">
          <option value="deposit">↑ Dépôt de fonds</option>
          <option value="withdrawal">↓ Retrait de fonds</option>
        </select>
      </div>
      <div class="field">
        <label class="mono">MONTANT ($)</label>
        <input type="number" name="amount" min="0.01" step="0.01" placeholder="ex: 500.00" required/>
      </div>
      <div class="field">
        <label class="mono">NOTE</label>
        <input type="text" name="note" placeholder="Raison du dépôt/retrait..."/>
      </div>
    </div>
    <div style="margin-top:16px">
      <button type="submit" class="btn-primary">ENREGISTRER</button>
    </div>
  </form>
</div>

<!-- Historique transactions -->
<div class="section-header">
  <span class="section-title mono">HISTORIQUE DES TRANSACTIONS</span>
</div>
<div class="table-wrap">
  <div class="table-head mono" style="grid-template-columns:100px 120px 130px 1fr 60px">
    <span>Date</span><span>Type</span><span>Montant</span><span>Note</span><span></span>
  </div>
  <?php if(empty($transactions)): ?>
    <div class="empty mono">Aucune transaction enregistrée.</div>
  <?php else: foreach($transactions as $tx): ?>
    <div class="table-row" style="grid-template-columns:100px 120px 130px 1fr 60px">
      <span class="mono muted"><?= date('d/m/Y',strtotime($tx['date'])) ?></span>
      <span>
        <span class="tag <?= $tx['type']==='deposit'?'tag--win':'tag--loss' ?>">
          <?= $tx['type']==='deposit'?'↑ DÉPÔT':'↓ RETRAIT' ?>
        </span>
      </span>
      <span class="mono <?= $tx['type']==='deposit'?'up':'down' ?>">
        <?= $tx['type']==='deposit'?'+':'-' ?>$<?= number_format($tx['amount'],2) ?>
      </span>
      <span class="mono muted truncate"><?= htmlspecialchars($tx['note']?:'—') ?></span>
      <span>
        <a href="<?= APP_URL ?>/index.php/wallet/delete?id=<?= $tx['id'] ?>"
           class="btn-icon btn-icon--del" onclick="return confirm('Supprimer cette transaction ?')">✕</a>
      </span>
    </div>
  <?php endforeach; endif; ?>
</div>
