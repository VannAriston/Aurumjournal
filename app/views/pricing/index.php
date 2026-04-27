<?php
$hasActive = !empty($userSub) && ($userSub['status']==='active' || $userSub['free_access']);
$isLogged  = !empty($_SESSION['user_id']);
?>

<div style="max-width:860px;margin:0 auto;padding:40px 16px">

  <!-- Header -->
  <div style="text-align:center;margin-bottom:48px">
    <h1 style="font-size:36px;font-weight:800;letter-spacing:-1px;margin-bottom:12px">
      Choisir un abonnement
    </h1>
    <p class="mono muted" style="font-size:14px">
      Accès complet à toutes les fonctionnalités du journal de trading
    </p>
  </div>

  <?php if($hasActive): ?>
    <div class="flash flash--success mono" style="text-align:center;margin-bottom:32px">
      ✅ Tu as déjà un abonnement actif —
      <a href="<?= APP_URL ?>/index.php/subscription" style="color:var(--gold)">Voir mon abonnement</a>
    </div>
  <?php endif; ?>

  <!-- Plans -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:40px">
    <?php if(!isset($_SESSION['user_id'])): ?>
      <script>function goTo(plan){window.location='<?= APP_URL ?>/index.php/auth/login';}</script>
    <?php endif; ?>

    <!-- Mensuel -->
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:32px;display:flex;flex-direction:column;gap:16px">
      <div>
        <div class="mono" style="font-size:10px;letter-spacing:2px;color:var(--muted2);margin-bottom:8px">MENSUEL</div>
        <div style="font-size:40px;font-weight:800;letter-spacing:-1px;line-height:1">
          10€ <span style="font-size:16px;font-weight:400;color:var(--muted2)">/mois</span>
        </div>
        <div class="mono muted" style="font-size:12px;margin-top:4px">Résiliation à tout moment</div>
      </div>
      <ul style="list-style:none;display:flex;flex-direction:column;gap:8px;flex:1">
        <?php foreach(['Accès illimité au journal','Dashboard & statistiques','Calendrier de trades','Bloc-notes & objectifs','Upload de captures d\'écran','Export CSV'] as $f): ?>
          <li class="mono" style="font-size:12px;display:flex;gap:8px;align-items:center">
            <span style="color:var(--green)">✓</span> <?= $f ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if($isLogged && !$hasActive): ?>
        <form action="<?= APP_URL ?>/index.php/subscription/stripe" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="plan" value="monthly"/>
          <button type="submit" class="btn-primary" style="width:100%;text-align:center;padding:12px">
            💳 Payer par carte
          </button>
        </form>
        <form action="<?= APP_URL ?>/index.php/subscription/paypal" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="plan" value="monthly"/>
          <button type="submit" style="width:100%;background:#0070ba;color:#fff;font-family:'Syne',sans-serif;
            font-weight:700;font-size:12px;letter-spacing:1px;border:none;padding:12px;
            border-radius:8px;cursor:pointer;transition:opacity .15s">
            🅿 Payer via PayPal
          </button>
        </form>
      <?php elseif(!$isLogged): ?>
        <a href="<?= APP_URL ?>/index.php/auth/login" class="btn-primary" style="text-align:center;display:block;padding:12px">
          Se connecter pour s'abonner
        </a>
      <?php else: ?>
        <div class="mono muted" style="text-align:center;font-size:12px">Abonnement déjà actif</div>
      <?php endif; ?>
    </div>

    <!-- Annuel -->
    <div style="background:var(--surface);border:2px solid var(--gold);border-radius:16px;padding:32px;display:flex;flex-direction:column;gap:16px;position:relative">
      <div style="position:absolute;top:-12px;left:50%;transform:translateX(-50%);
        background:var(--gold);color:#09090b;font-family:'DM Mono',monospace;
        font-size:10px;font-weight:700;padding:4px 14px;border-radius:20px;letter-spacing:1px;white-space:nowrap">
        ⭐ MEILLEURE OFFRE — 2 MOIS OFFERTS
      </div>
      <div>
        <div class="mono" style="font-size:10px;letter-spacing:2px;color:var(--muted2);margin-bottom:8px">ANNUEL</div>
        <div style="font-size:40px;font-weight:800;letter-spacing:-1px;line-height:1;color:var(--gold)">
          100€ <span style="font-size:16px;font-weight:400;color:var(--muted2)">/an</span>
        </div>
        <div class="mono" style="font-size:12px;color:var(--green);margin-top:4px">Soit 8,33€/mois — Économise 20€</div>
      </div>
      <ul style="list-style:none;display:flex;flex-direction:column;gap:8px;flex:1">
        <?php foreach(['Accès illimité au journal','Dashboard & statistiques','Calendrier de trades','Bloc-notes & objectifs','Upload de captures d\'écran','Export CSV','Priorité au support'] as $f): ?>
          <li class="mono" style="font-size:12px;display:flex;gap:8px;align-items:center">
            <span style="color:var(--green)">✓</span> <?= $f ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if($isLogged && !$hasActive): ?>
        <form action="<?= APP_URL ?>/index.php/subscription/stripe" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="plan" value="annual"/>
          <button type="submit" class="btn-primary" style="width:100%;text-align:center;padding:12px;background:var(--gold)">
            💳 Payer par carte
          </button>
        </form>
        <form action="<?= APP_URL ?>/index.php/subscription/paypal" method="POST">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="plan" value="annual"/>
          <button type="submit" style="width:100%;background:#0070ba;color:#fff;font-family:'Syne',sans-serif;
            font-weight:700;font-size:12px;letter-spacing:1px;border:none;padding:12px;
            border-radius:8px;cursor:pointer">
            🅿 Payer via PayPal
          </button>
        </form>
      <?php elseif(!$isLogged): ?>
        <a href="<?= APP_URL ?>/index.php/auth/login" class="btn-primary" style="text-align:center;display:block;padding:12px">
          Se connecter pour s'abonner
        </a>
      <?php else: ?>
        <div class="mono muted" style="text-align:center;font-size:12px">Abonnement déjà actif</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- FAQ -->
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:24px">
    <div class="mono" style="font-size:10px;letter-spacing:2px;color:var(--muted2);margin-bottom:16px">QUESTIONS FRÉQUENTES</div>
    <?php foreach([
      ['Puis-je annuler à tout moment ?', 'Oui. Pour le mensuel, l\'accès reste actif jusqu\'à la fin de la période payée. Pour l\'annuel, l\'accès est garanti jusqu\'à la date d\'expiration.'],
      ['Que se passe-t-il si je ne renouvelle pas ?', 'Tu disposes d\'une période de grâce de 3 jours après l\'expiration. Tes données sont conservées pendant 30 jours après expiration.'],
      ['Mes données sont-elles sécurisées ?', 'Oui. Les paiements sont traités directement par Stripe et PayPal — aucune donnée de carte n\'est stockée sur nos serveurs.'],
    ] as [$q, $a]): ?>
      <div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border)">
        <div style="font-weight:600;font-size:13px;margin-bottom:6px"><?= $q ?></div>
        <div class="mono muted" style="font-size:12px;line-height:1.6"><?= $a ?></div>
      </div>
    <?php endforeach; ?>
  </div>

</div>
