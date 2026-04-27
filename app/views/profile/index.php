<div class="page-header">
  <div>
    <h1 class="page-title">Mon profil</h1>
    <p class="page-sub mono">Gérer tes informations et ton mot de passe</p>
  </div>
</div>

<div class="profile-grid">

  <!-- Informations -->
  <div class="form-card">
    <div class="form-title mono">INFORMATIONS DU COMPTE</div>
    <form action="<?= APP_URL ?>/index.php/profile/update" method="POST">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
      <div class="form-grid-2">
        <div class="field">
          <label class="mono">PSEUDO</label>
          <input type="text" name="username" required minlength="3"
                 value="<?= htmlspecialchars($user['username']) ?>"/>
        </div>
        <div class="field">
          <label class="mono">EMAIL</label>
          <input type="email" name="email" required
                 value="<?= htmlspecialchars($user['email']) ?>"/>
        </div>
      </div>
      <div class="field" style="margin-top:12px">
        <label class="mono">MEMBRE DEPUIS</label>
        <input type="text" value="<?= date('d/m/Y', strtotime($user['created_at'])) ?>" disabled
               style="opacity:.5;cursor:not-allowed"/>
      </div>
      <div class="field" style="margin-top:12px">
        <label class="mono">RÔLE</label>
        <input type="text" value="<?= $user['role'] === 'admin' ? '👑 Administrateur' : '👤 Utilisateur' ?>" disabled
               style="opacity:.5;cursor:not-allowed"/>
      </div>
      <button type="submit" class="btn-primary" style="margin-top:20px">METTRE À JOUR</button>
    </form>
  </div>

  <!-- Mot de passe -->
  <div class="form-card">
    <div class="form-title mono">CHANGER LE MOT DE PASSE</div>
    <form action="<?= APP_URL ?>/index.php/profile/password" method="POST">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
      <div class="field">
        <label class="mono">MOT DE PASSE ACTUEL</label>
        <input type="password" name="current_password" required placeholder="••••••••"
               autocomplete="current-password"/>
      </div>
      <div class="field" style="margin-top:12px">
        <label class="mono">NOUVEAU MOT DE PASSE <span class="muted">(8 car. min)</span></label>
        <input type="password" name="new_password" required minlength="8" placeholder="••••••••"
               autocomplete="new-password"/>
      </div>
      <div class="field" style="margin-top:12px">
        <label class="mono">CONFIRMER</label>
        <input type="password" name="confirm_password" required minlength="8" placeholder="••••••••"
               autocomplete="new-password"/>
      </div>
      <button type="submit" class="btn-primary" style="margin-top:20px">CHANGER LE MOT DE PASSE</button>
    </form>
  </div>

</div>

<style>
.profile-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:700px){.profile-grid{grid-template-columns:1fr}}
</style>
