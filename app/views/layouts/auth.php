<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title><?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css"/>
</head>
<body class="auth-body">
<div class="auth-wrap">
  <?php if (!empty($flash)): ?>
    <div class="flash flash--<?= $flash['type'] ?> mono"><?= htmlspecialchars($flash['message']) ?></div>
  <?php endif; ?>
  <?= $pageContent ?>
</div>
</body>
</html>
