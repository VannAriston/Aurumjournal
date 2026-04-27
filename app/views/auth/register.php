<div class="auth-card">
  <div class="auth-logo">Aurum<span> Journal</span></div>
  <p class="auth-subtitle mono">CRÉER MON COMPTE</p>
  <p class="mono muted" style="font-size:12px;margin-bottom:20px;line-height:1.6">
    Saisis le code d'invitation reçu par email ainsi que l'email associé à ta demande.
  </p>
  <form action="<?= APP_URL ?>/index.php/auth/register" method="POST" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
    <div class="field">
      <label class="mono">CODE D'INVITATION</label>
      <input type="text" name="invite_code" required placeholder="XXX-XXXX-XXX"
             style="letter-spacing:2px;text-transform:uppercase;font-size:15px;text-align:center"
             autocomplete="off"/>
    </div>
    <div class="field">
      <label class="mono">EMAIL <span class="muted">(celui de ta demande)</span></label>
      <input type="email" name="email" required placeholder="you@example.com"/>
    </div>
    <div class="field">
      <label class="mono">PSEUDO</label>
      <input type="text" name="username" required minlength="3" placeholder="MonPseudo"/>
    </div>
    <div class="field">
      <label class="mono">MOT DE PASSE <span class="muted">(8 car. min)</span></label>
      <div style="position:relative">
        <input type="password" name="password" id="pw2" required minlength="8" placeholder="••••••••"
               autocomplete="new-password"
               style="width:100%;padding-right:42px;box-sizing:border-box"/>
        <button type="button" id="pw2-btn"
                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                       background:none;border:none;cursor:pointer;color:#71717a;padding:2px"
                onclick="(function(){var i=document.getElementById('pw2');var b=document.getElementById('pw2-btn');var show=i.type==='password';i.type=show?'text':'password';b.innerHTML=show?'<svg width=&quot;18&quot; height=&quot;18&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94&quot;/><path d=&quot;M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19&quot;/><line x1=&quot;1&quot; y1=&quot;1&quot; x2=&quot;23&quot; y2=&quot;23&quot;/></svg>':'<svg width=&quot;18&quot; height=&quot;18&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z&quot;/><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;3&quot;/></svg>';})()">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
    </div>
    <div class="field">
      <label class="mono">CONFIRMER</label>
      <div style="position:relative">
        <input type="password" name="confirm" id="pw3" required minlength="8" placeholder="••••••••"
               autocomplete="new-password"
               style="width:100%;padding-right:42px;box-sizing:border-box"/>
        <button type="button" id="pw3-btn"
                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                       background:none;border:none;cursor:pointer;color:#71717a;padding:2px"
                onclick="(function(){var i=document.getElementById('pw3');var b=document.getElementById('pw3-btn');var show=i.type==='password';i.type=show?'text':'password';b.innerHTML=show?'<svg width=&quot;18&quot; height=&quot;18&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94&quot;/><path d=&quot;M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19&quot;/><line x1=&quot;1&quot; y1=&quot;1&quot; x2=&quot;23&quot; y2=&quot;23&quot;/></svg>':'<svg width=&quot;18&quot; height=&quot;18&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z&quot;/><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;3&quot;/></svg>';})()">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
    </div>
    <button type="submit" class="btn-primary">CRÉER MON COMPTE</button>
  </form>
  <p class="auth-switch mono">Pas encore de code ? <a href="<?= APP_URL ?>/index.php/auth/request">Faire une demande</a></p>
  <p class="auth-switch mono">Déjà un compte ? <a href="<?= APP_URL ?>/index.php/auth/login">Se connecter</a></p>
</div>
