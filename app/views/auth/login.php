<div class="auth-card">
  <div class="auth-logo">Aurum<span> Journal</span></div>
  <p class="auth-subtitle mono">TRADING JOURNAL</p>
  <form action="<?= APP_URL ?>/index.php/auth/login" method="POST" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
    <div class="field">
      <label class="mono">EMAIL</label>
      <input type="email" name="email" required placeholder="you@example.com" autocomplete="email"/>
    </div>
    <div class="field">
      <label class="mono">MOT DE PASSE</label>
      <div style="position:relative">
        <input type="password" name="password" id="pw1" required placeholder="••••••••"
               autocomplete="current-password"
               style="width:100%;padding-right:42px;box-sizing:border-box"/>
        <button type="button" id="pw1-btn"
                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                       background:none;border:none;cursor:pointer;color:#71717a;padding:2px"
                onclick="(function(){var i=document.getElementById('pw1');var b=document.getElementById('pw1-btn');var show=i.type==='password';i.type=show?'text':'password';b.innerHTML=show?'<svg width=&quot;18&quot; height=&quot;18&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94&quot;/><path d=&quot;M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19&quot;/><line x1=&quot;1&quot; y1=&quot;1&quot; x2=&quot;23&quot; y2=&quot;23&quot;/></svg>':'<svg width=&quot;18&quot; height=&quot;18&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z&quot;/><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;3&quot;/></svg>'})()">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
    </div>
    <button type="submit" class="btn-primary">SE CONNECTER</button>
  </form>
  <p class="auth-switch mono">Pas de compte ? <a href="<?= APP_URL ?>/index.php/auth/request">Demander l'accès</a></p>
</div>
