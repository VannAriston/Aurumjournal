<div class="auth-card">
  <div class="auth-logo">Aurum<span> Journal</span></div>
  <p class="auth-subtitle mono">DEMANDE D'ACCÈS</p>
  <p class="mono muted" style="font-size:12px;margin-bottom:20px;line-height:1.6">
    L'accès à cette plateforme est sur invitation. Remplis ce formulaire —
    l'administrateur examinera ta demande et t'enverra un code d'accès par email.
  </p>
  <form action="<?= APP_URL ?>/index.php/auth/request" method="POST" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
    <div class="field">
      <label class="mono">PSEUDO SOUHAITÉ</label>
      <input type="text" name="username" required minlength="3" placeholder="MonPseudo"/>
    </div>
    <div class="field">
      <label class="mono">EMAIL</label>
      <input type="email" name="email" required placeholder="you@example.com"/>
    </div>
    <div class="field">
      <label class="mono">POURQUOI VEUX-TU REJOINDRE ? <span class="muted">(optionnel)</span></label>
      <textarea name="message" rows="3" style="background:var(--surface2);border:1px solid var(--border2);
        color:var(--text);font-family:'DM Mono',monospace;font-size:12px;padding:10px;
        border-radius:8px;resize:vertical;width:100%"
        placeholder="Je suis trader depuis X ans et je veux..."></textarea>
    </div>
    <button type="submit" class="btn-primary">ENVOYER LA DEMANDE</button>
  </form>
  <p class="auth-switch mono">Déjà un code ? <a href="<?= APP_URL ?>/index.php/auth/register">Créer mon compte</a></p>
  <p class="auth-switch mono">Déjà un compte ? <a href="<?= APP_URL ?>/index.php/auth/login">Se connecter</a></p>
</div>
