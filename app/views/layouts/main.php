<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="description" content="Aurum Journal — Le journal de trading professionnel pour trader l'or XAU/USD. Suivez vos performances, analysez vos trades et améliorez votre stratégie."/>
<meta name="keywords" content="journal trading, XAU/USD, or, trading journal, suivi trades"/>
<meta property="og:title" content="Aurum Journal"/>
<meta property="og:description" content="Journal de trading professionnel pour XAU/USD"/>
  <title><?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css"/>
</head>
<body>

<?php
$isAdmin = ($_SESSION['role']??'user')==='admin';
$pending = 0;
if($isAdmin){ $invM = new InviteModel(); $pending = $invM->getPendingCount(); }
$currentUri = $_SERVER['REQUEST_URI'];
function navActive(string $path, string $uri): string {
    return strpos($uri, $path) !== false ? 'active' : '';
}
?>

<nav class="navbar">
  <a href="<?= APP_URL ?>/index.php/dashboard" class="nav-logo">Aurum<span> Journal</span></a>

  <!-- Liens desktop -->
  <div class="nav-links">
    <a href="<?= APP_URL ?>/index.php/dashboard" class="nav-link <?= navActive('/dashboard',$currentUri) ?>">Dashboard</a>
    <a href="<?= APP_URL ?>/index.php/trades"    class="nav-link <?= strpos($currentUri,'/trades')!==false&&strpos($currentUri,'/dashboard')===false?'active':'' ?>">Trades</a>
    <a href="<?= APP_URL ?>/index.php/calendar"  class="nav-link <?= navActive('/calendar',$currentUri) ?>">Calendrier</a>
    <a href="<?= APP_URL ?>/index.php/wallet"    class="nav-link <?= navActive('/wallet',$currentUri) ?>">Portefeuille</a>
    <a href="<?= APP_URL ?>/index.php/notebook"  class="nav-link <?= navActive('/notebook',$currentUri) ?>">Bloc-notes</a>
    <a href="<?= APP_URL ?>/index.php/strategy"  class="nav-link <?= navActive('/strategy',$currentUri) ?>">Stratégies</a>
    <?php if($isAdmin): ?>
    <a href="<?= APP_URL ?>/index.php/admin" class="nav-link nav-link--admin <?= navActive('/admin',$currentUri) ?>">
      👑 Admin<?php if($pending>0): ?> <span class="nav-badge"><?= $pending ?></span><?php endif; ?>
    </a>
    <?php endif; ?>
  </div>

  <!-- Droite desktop -->
  <div class="nav-right">
    <div class="nav-capital mono">
      <span class="label-xs">CAPITAL</span>
      <span class="<?= ($_SESSION['capital']??0)>=($_SESSION['capital_initial']??1000)?'up':'down' ?>">
        $<?= number_format($_SESSION['capital']??0,2) ?>
      </span>
    </div>
    <a href="<?= APP_URL ?>/index.php/profile" class="nav-profile <?= navActive('/profile',$currentUri) ?>">
      <span class="nav-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></span>
      <span class="nav-username mono"><?= htmlspecialchars($_SESSION['username']) ?></span>
    </a>
    <a href="<?= APP_URL ?>/index.php/auth/logout" class="btn-logout mono">DÉCO</a>

    <!-- Hamburger mobile -->
    <button class="nav-hamburger" id="hamburger" onclick="toggleMenu()" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Menu mobile overlay -->
<div class="nav-mobile" id="nav-mobile">
  <!-- Capital en haut du menu mobile -->
  <div class="nav-mobile-capital mono">
    Capital : <span>$<?= number_format($_SESSION['capital']??0,2) ?></span>
  </div>
  <div class="nav-mobile-divider"></div>

  <a href="<?= APP_URL ?>/index.php/dashboard" class="nav-link <?= navActive('/dashboard',$currentUri) ?>" onclick="closeMenu()">Dashboard</a>
  <a href="<?= APP_URL ?>/index.php/trades"    class="nav-link <?= strpos($currentUri,'/trades')!==false&&strpos($currentUri,'/dashboard')===false?'active':'' ?>" onclick="closeMenu()">Trades</a>
  <a href="<?= APP_URL ?>/index.php/calendar"  class="nav-link <?= navActive('/calendar',$currentUri) ?>" onclick="closeMenu()">Calendrier</a>
  <a href="<?= APP_URL ?>/index.php/wallet"    class="nav-link <?= navActive('/wallet',$currentUri) ?>" onclick="closeMenu()">Portefeuille</a>
  <a href="<?= APP_URL ?>/index.php/notebook"  class="nav-link <?= navActive('/notebook',$currentUri) ?>" onclick="closeMenu()">Bloc-notes</a>
  <a href="<?= APP_URL ?>/index.php/strategy"  class="nav-link <?= navActive('/strategy',$currentUri) ?>" onclick="closeMenu()">Stratégies</a>
  <?php if($isAdmin): ?>
  <a href="<?= APP_URL ?>/index.php/admin" class="nav-link nav-link--admin <?= navActive('/admin',$currentUri) ?>" onclick="closeMenu()">
    👑 Admin<?php if($pending>0): ?> <span class="nav-badge"><?= $pending ?></span><?php endif; ?>
  </a>
  <?php endif; ?>

  <div class="nav-mobile-divider"></div>
  <a href="<?= APP_URL ?>/index.php/profile" class="nav-link <?= navActive('/profile',$currentUri) ?>" onclick="closeMenu()">
    👤 Mon profil (<?= htmlspecialchars($_SESSION['username']) ?>)
  </a>
  <a href="<?= APP_URL ?>/index.php/auth/logout" class="nav-link" style="color:var(--red)">🚪 Déconnexion</a>
</div>

<main class="page">
  <?php if(!empty($flash)): ?>
    <div class="flash flash--<?= $flash['type'] ?> mono"><?= $flash['message'] ?></div>
  <?php endif; ?>
  <?= $pageContent ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= APP_URL ?>/assets/app.js"></script>
<script>
function toggleMenu(){
  const h=document.getElementById('hamburger');
  const m=document.getElementById('nav-mobile');
  h.classList.toggle('open');
  m.classList.toggle('open');
  document.body.style.overflow=m.classList.contains('open')?'hidden':'';
}
function closeMenu(){
  document.getElementById('hamburger').classList.remove('open');
  document.getElementById('nav-mobile').classList.remove('open');
  document.body.style.overflow='';
}
// Ferme le menu au resize vers desktop
window.addEventListener('resize',()=>{ if(window.innerWidth>900) closeMenu(); });
</script>

<script>
// Avertissement 5 min avant expiration de session (2h)
(function(){
  const TIMEOUT = 7200; // secondes
  const WARN    = 300;  // avertir 5 min avant
  let lastActivity = Date.now();
  
  function resetTimer(){ lastActivity = Date.now(); }
  ['click','keypress','scroll','mousemove'].forEach(e => document.addEventListener(e, resetTimer, {passive:true}));
  
  setInterval(function(){
    const idle = Math.floor((Date.now() - lastActivity) / 1000);
    if(idle >= TIMEOUT - WARN && idle < TIMEOUT) {
      const remaining = Math.ceil((TIMEOUT - idle) / 60);
      if(!document.getElementById('session-warn')) {
        const div = document.createElement('div');
        div.id = 'session-warn';
        div.style.cssText = 'position:fixed;bottom:16px;right:16px;background:#18181b;border:1px solid #c9a84c;color:#c9a84c;font-family:monospace;font-size:12px;padding:10px 14px;border-radius:8px;z-index:9999';
        div.innerHTML = '⏰ Session expire dans <span id="sw-min">'+remaining+'</span> min — <a href="<?= APP_URL ?>/index.php/dashboard" style="color:#3ecf8e;text-decoration:none">Rester connecté</a>';
        document.body.appendChild(div);
      } else {
        document.getElementById('sw-min').textContent = remaining;
      }
    } else if(idle < TIMEOUT - WARN) {
      const w = document.getElementById('session-warn');
      if(w) w.remove();
    }
  }, 30000); // vérifie toutes les 30s
})();
</script>
<footer style="text-align:center;padding:30px 20px;margin-top:40px;border-top:1px solid var(--border)">
  <a href="<?= APP_URL ?>/index.php/legal/mentions" 
     style="color:var(--muted2);margin:0 16px;font-size:13px;text-decoration:none;letter-spacing:.5px">
    Mentions légales
  </a>
  <a href="<?= APP_URL ?>/index.php/legal/cgv" 
     style="color:var(--muted2);margin:0 16px;font-size:13px;text-decoration:none;letter-spacing:.5px">
    CGV
  </a>
</footer>

</body>
</html>
