<div class="page-header">
  <div>
    <h1 class="page-title">Bloc-notes</h1>
    <p class="page-sub mono">
      <?php if(!empty($notebook['updated_at'])): ?>
        Dernière sauvegarde : <?= date('d/m/Y à H:i', strtotime($notebook['updated_at'])) ?>
      <?php else: ?>
        Non encore sauvegardé
      <?php endif; ?>
    </p>
  </div>
  <button form="notebook-form" type="submit" class="btn-primary">💾 SAUVEGARDER</button>
</div>

<form id="notebook-form" action="<?= APP_URL ?>/index.php/notebook/save" method="POST">
  <input type="hidden" name="_csrf" value="<?= $csrf_token ?? '' ?>"/>
  <div class="notebook-grid">

    <div class="notebook-card">
      <div class="notebook-header">
        <span class="notebook-icon">🎯</span>
        <span class="notebook-title mono">OBJECTIFS</span>
      </div>
      <textarea name="objectives" class="notebook-textarea" placeholder="Mes objectifs de trading...
- Atteindre X% de rendement mensuel
- Réduire mon drawdown max à Y%
- Maîtriser la stratégie breakout..."><?= htmlspecialchars($notebook['objectives'] ?? '') ?></textarea>
    </div>

    <div class="notebook-card">
      <div class="notebook-header">
        <span class="notebook-icon">📋</span>
        <span class="notebook-title mono">RÈGLES DE TRADING</span>
      </div>
      <textarea name="trading_rules" class="notebook-textarea" placeholder="Mes règles à ne jamais enfreindre...
- Ne jamais risquer plus de 1% par trade
- Toujours placer un stop-loss
- Ne pas trader pendant les news
- Max 3 trades perdants par jour..."><?= htmlspecialchars($notebook['trading_rules'] ?? '') ?></textarea>
    </div>

    <div class="notebook-card">
      <div class="notebook-header">
        <span class="notebook-icon">📝</span>
        <span class="notebook-title mono">NOTES LIBRES</span>
      </div>
      <textarea name="notes" class="notebook-textarea" placeholder="Notes diverses, idées, observations de marché...
- Zone de résistance H4 sur XAU/USD à 2350$
- Le DXY corrèle inversement avec l'or
- Setup intéressant à surveiller cette semaine..."><?= htmlspecialchars($notebook['notes'] ?? '') ?></textarea>
    </div>

    <div class="notebook-card">
      <div class="notebook-header">
        <span class="notebook-icon">🧠</span>
        <span class="notebook-title mono">JOURNAL MENTAL</span>
      </div>
      <textarea name="mental_journal" class="notebook-textarea" placeholder="Comment je me suis senti aujourd'hui...
- État émotionnel avant de trader
- Ai-je respecté mon plan ?
- Leçons apprises
- Ce que j'aurais dû faire différemment..."><?= htmlspecialchars($notebook['mental_journal'] ?? '') ?></textarea>
    </div>

  </div>
  <div style="margin-top:20px;text-align:right">
    <button type="submit" class="btn-primary">💾 SAUVEGARDER TOUT</button>
  </div>
</form>
