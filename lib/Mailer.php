<?php
// ============================================================
//  lib/Mailer.php — Mailer SMTP natif PHP (compatible Gmail)
//  Pas de dépendance externe, fonctionne avec Gmail SSL/TLS
// ============================================================

class MailerException extends Exception {}

class Mailer {
    private string $host;
    private int    $port;
    private string $user;
    private string $pass;
    private string $fromEmail;
    private string $fromName;
    private bool   $debug;

    public function __construct() {
        $this->host      = MAIL_HOST;
        $this->port      = MAIL_PORT;
        $this->user      = MAIL_USER;
        $this->pass      = MAIL_PASS;
        $this->fromEmail = MAIL_FROM;
        $this->fromName  = MAIL_FROM_NAME;
        $this->debug     = defined('MAIL_DEBUG') && MAIL_DEBUG;
    }

    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
        try {
            $socket = $this->connect();
            $this->authenticate($socket);
            $this->sendMail($socket, $toEmail, $toName, $subject, $htmlBody);
            $this->cmd($socket, 'QUIT');
            fclose($socket);
            return true;
        } catch (MailerException $e) {
            error_log('[Mailer] Erreur : ' . $e->getMessage());
            return false;
        }
    }

    private function connect() {
        $ctx = stream_context_create(['ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true,
        ]]);

        $socket = stream_socket_client(
            'ssl://' . $this->host . ':' . $this->port,
            $errno, $errstr, 30,
            STREAM_CLIENT_CONNECT, $ctx
        );

        if (!$socket) throw new MailerException("Connexion SMTP échouée : $errstr ($errno)");
        stream_set_timeout($socket, 30);

        $this->read($socket); // 220 greeting
        $this->cmd($socket, 'EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return $socket;
    }

    private function authenticate($socket): void {
        $this->cmd($socket, 'AUTH LOGIN');
        $this->cmd($socket, base64_encode($this->user));
        $resp = $this->cmd($socket, base64_encode($this->pass));
        if (strpos($resp, '235') === false) {
            throw new MailerException("Authentification SMTP échouée. Vérifie ton mot de passe d'application Gmail.");
        }
    }

    private function sendMail($socket, string $toEmail, string $toName, string $subject, string $htmlBody): void {
        $this->cmd($socket, 'MAIL FROM:<' . $this->fromEmail . '>');
        $this->cmd($socket, 'RCPT TO:<' . $toEmail . '>');
        $this->cmd($socket, 'DATA');

        $boundary = '----=_Part_' . md5(uniqid());
        $date     = date('r');
        $msgId    = '<' . uniqid() . '@' . ($_SERVER['HTTP_HOST'] ?? 'trade') . '>';

        $headers  = "Date: $date\r\n";
        $headers .= "Message-ID: $msgId\r\n";
        $headers .= "From: " . $this->encodeHeader($this->fromName) . " <{$this->fromEmail}>\r\n";
        $headers .= "To: " . $this->encodeHeader($toName) . " <$toEmail>\r\n";
        $headers .= "Subject: " . $this->encodeHeader($subject) . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
        $headers .= "X-Mailer: TradeJournal-Mailer/1.0\r\n";

        $textBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

        $body  = "--$boundary\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($textBody)) . "\r\n";
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";
        $body .= "--$boundary--\r\n";

        $message = $headers . "\r\n" . $body . "\r\n.";
        $this->cmd($socket, $message);
    }

    private function cmd($socket, string $cmd): string {
        fwrite($socket, $cmd . "\r\n");
        return $this->read($socket);
    }

    private function read($socket): string {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        if ($this->debug) error_log('[SMTP] ' . trim($response));
        return $response;
    }

    private function encodeHeader(string $str): string {
        if (preg_match('/[^\x20-\x7E]/', $str)) {
            return '=?UTF-8?B?' . base64_encode($str) . '?=';
        }
        return $str;
    }

    // ── Templates d'emails ─────────────────────────────────────

    public static function templateNewRequest(string $username, string $email, string $message, string $adminUrl): string {
        return '<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}
.container{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}
.header{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}
.logo{font-size:22px;font-weight:800;color:#e4e4e7}
.logo span{color:#c9a84c}
.body{padding:32px}
.title{font-size:18px;font-weight:700;margin-bottom:16px}
.info-row{display:flex;gap:12px;margin-bottom:10px;font-size:14px}
.label{color:#71717a;min-width:80px}
.value{color:#e4e4e7;font-weight:500}
.msg-box{background:#18181b;border:1px solid #27272a;border-radius:8px;padding:14px;margin:16px 0;font-size:13px;color:#a1a1aa;line-height:1.6}
.btn{display:inline-block;background:#c9a84c;color:#09090b;font-weight:700;padding:12px 24px;border-radius:8px;text-decoration:none;font-size:14px;margin-top:16px}
.footer{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}
</style></head>
<body>
<div class="container">
  <div class="header"><div class="logo">Aurum<span>Journal</span> Journal</div></div>
  <div class="body">
    <div class="title">🔔 Nouvelle demande d\'accès</div>
    <div class="info-row"><span class="label">Pseudo</span><span class="value">' . htmlspecialchars($username) . '</span></div>
    <div class="info-row"><span class="label">Email</span><span class="value">' . htmlspecialchars($email) . '</span></div>
    ' . ($message ? '<div class="msg-box">' . nl2br(htmlspecialchars($message)) . '</div>' : '') . '
    <a href="' . $adminUrl . '" class="btn">→ Voir le panel Admin</a>
  </div>
  <div class="footer">Trade Journal · Notification automatique</div>
</div>
</body></html>';
    }

    public static function templateCodeSent(string $username, string $code, string $registerUrl, string $expiresAt): string {
        return '<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}
.container{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}
.header{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}
.logo{font-size:22px;font-weight:800;color:#e4e4e7}
.logo span{color:#c9a84c}
.body{padding:32px}
.title{font-size:18px;font-weight:700;margin-bottom:8px}
.sub{color:#71717a;font-size:13px;margin-bottom:24px}
.code-box{background:#18181b;border:2px solid #c9a84c;border-radius:10px;padding:20px;text-align:center;margin:20px 0}
.code{font-family:monospace;font-size:28px;font-weight:700;letter-spacing:4px;color:#c9a84c}
.code-label{font-size:11px;color:#71717a;margin-top:6px;letter-spacing:1px}
.expires{font-size:12px;color:#71717a;margin-top:8px}
.btn{display:inline-block;background:#c9a84c;color:#09090b;font-weight:700;padding:12px 24px;border-radius:8px;text-decoration:none;font-size:14px;margin-top:8px}
.footer{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}
</style></head>
<body>
<div class="container">
  <div class="header"><div class="logo">XAU<span>/USD</span> Journal</div></div>
  <div class="body">
    <div class="title">🎉 Ta demande a été approuvée !</div>
    <div class="sub">Bonjour ' . htmlspecialchars($username) . ', voici ton code d\'accès unique.</div>
    <div class="code-box">
      <div class="code">' . htmlspecialchars($code) . '</div>
      <div class="code-label">CODE D\'INVITATION</div>
    </div>
    <div class="expires">⏰ Ce code expire le ' . htmlspecialchars($expiresAt) . '</div>
    <p style="font-size:13px;color:#a1a1aa;margin:16px 0">Rends-toi sur la page d\'inscription et saisis ce code avec l\'email que tu as utilisé pour ta demande.</p>
    <a href="' . $registerUrl . '" class="btn">→ Créer mon compte</a>
  </div>
  <div class="footer">Code à usage unique · Ne partage pas ce code</div>
</div>
</body></html>';
    }

    public static function templatePaymentConfirm(string $username, string $plan, float $amount, string $method): string {
        $planLabel = $plan === 'annual' ? 'Annuel (100€/an)' : 'Mensuel (10€/mois)';
        $duration  = $plan === 'annual' ? '1 an' : '1 mois';
        return '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}
.container{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}
.header{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}
.logo{font-size:22px;font-weight:800}.logo span{color:#c9a84c}
.body{padding:32px}.title{font-size:18px;font-weight:700;margin-bottom:16px}
.info{background:#18181b;border:1px solid #27272a;border-radius:8px;padding:16px;margin:16px 0}
.row{display:flex;justify-content:space-between;margin-bottom:8px;font-size:13px}
.label{color:#71717a}.value{font-weight:600}
.footer{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}
</style></head><body>
<div class="container">
  <div class="header"><div class="logo">XAU<span>/USD</span> Journal</div></div>
  <div class="body">
    <div class="title">✅ Paiement confirmé !</div>
    <p style="font-size:13px;color:#a1a1aa;margin-bottom:16px">Bonjour ' . htmlspecialchars($username) . ', ton paiement a été reçu et ton accès est activé.</p>
    <div class="info">
      <div class="row"><span class="label">Plan</span><span class="value">' . $planLabel . '</span></div>
      <div class="row"><span class="label">Montant</span><span class="value" style="color:#c9a84c">' . number_format($amount,2) . '€</span></div>
      <div class="row"><span class="label">Méthode</span><span class="value">' . $method . '</span></div>
      <div class="row"><span class="label">Durée</span><span class="value">' . $duration . '</span></div>
    </div>
    <p style="font-size:13px;color:#a1a1aa">Ton accès est immédiatement actif. Merci pour ta confiance !</p>
  </div>
  <div class="footer">Trade Journal · Reçu de paiement automatique</div>
</div></body></html>';
    }

    // ── Email bienvenue + essai 7 jours ─────────────────────────
    public static function templateTrialWelcome(string $username, string $trialEndsAt, string $pricingUrl): string {
        $date = date('d/m/Y', strtotime($trialEndsAt));
        $html  = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><style>';
        $html .= 'body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}';
        $html .= '.c{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}';
        $html .= '.h{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}';
        $html .= '.logo{font-size:22px;font-weight:800}.logo span{color:#c9a84c}';
        $html .= '.b{padding:32px}.t{font-size:18px;font-weight:700;margin-bottom:12px}';
        $html .= '.box{background:#18181b;border:1px solid #c9a84c;border-radius:8px;padding:16px;margin:16px 0;text-align:center}';
        $html .= '.days{font-size:36px;font-weight:800;color:#c9a84c;line-height:1}';
        $html .= '.sub{font-size:12px;color:#71717a;margin-top:4px}';
        $html .= '.btn{display:inline-block;background:#c9a84c;color:#09090b;font-weight:700;padding:12px 24px;border-radius:8px;text-decoration:none;font-size:14px;margin-top:16px}';
        $html .= '.f{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}';
        $html .= '</style></head><body>';
        $html .= '<div class="c"><div class="h"><div class="logo">Aurum<span> Journal</span> </div></div>';
        $html .= '<div class="b">';
        $html .= '<div class="t">🎉 Bienvenue ' . htmlspecialchars($username) . ' !</div>';
        $html .= '<p style="font-size:13px;color:#a1a1aa;margin-bottom:16px">Ton compte a été créé. Tu bénéficies d&#39;une période d&#39;essai gratuite.</p>';
        $html .= '<div class="box"><div class="days">7 jours</div>';
        $html .= '<div class="sub">d&#39;essai gratuit jusqu&#39;au ' . $date . '</div></div>';
        $html .= '<p style="font-size:13px;color:#a1a1aa">Profite de cette periode pour explorer toutes les fonctionnalites.</p>';
        $html .= '<a href="' . $pricingUrl . '" class="btn">Voir les abonnements</a>';
        $html .= '</div><div class="f">Trade Journal · Email automatique</div></div></body></html>';
        return $html;
    }

    // ── Email fin de période d'essai ─────────────────────────────
    public static function templateTrialExpired(string $username, string $pricingUrl): string {
        $html  = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><style>';
        $html .= 'body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}';
        $html .= '.c{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}';
        $html .= '.h{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}';
        $html .= '.logo{font-size:22px;font-weight:800}.logo span{color:#c9a84c}';
        $html .= '.b{padding:32px}.t{font-size:18px;font-weight:700;margin-bottom:12px}';
        $html .= '.box{background:#18181b;border:1px solid #f87171;border-radius:8px;padding:16px;margin:16px 0}';
        $html .= '.btn{display:inline-block;background:#c9a84c;color:#09090b;font-weight:700;padding:12px 24px;border-radius:8px;text-decoration:none;font-size:14px;margin-top:16px}';
        $html .= '.f{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}';
        $html .= '</style></head><body>';
        $html .= '<div class="c"><div class="h"><div class="logo">Aurum<span> Journal</span> </div></div>';
        $html .= '<div class="b">';
        $html .= '<div class="t">Ta periode d&#39;essai est terminee</div>';
        $html .= '<p style="font-size:13px;color:#a1a1aa;margin-bottom:16px">Bonjour ' . htmlspecialchars($username) . ', ta période d&#39;essai gratuite de 7 jours est arrivée à son terme.</p>';
        $html .= '<div class="box"><p style="font-size:13px;color:#a1a1aa;margin:0">Choisis un abonnement pour continuer a acceder a toutes les fonctionnalites.</p></div>';
        $html .= '<p style="font-size:13px;color:#a1a1aa">A partir de <strong style="color:#e4e4e7">10eur/mois</strong> ou <strong style="color:#c9a84c">100eur/an</strong>.</p>';
        $html .= '<a href="' . $pricingUrl . '" class="btn">Choisir mon abonnement</a>';
        $html .= '</div><div class="f">Trade Journal · Email automatique</div></div></body></html>';
        return $html;
    }

    // ── Email accès gratuit accordé ───────────────────────────────
    public static function templateFreeAccessGranted(string $username, string $siteUrl): string {
        $html  = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><style>';
        $html .= 'body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}';
        $html .= '.c{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}';
        $html .= '.h{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}';
        $html .= '.logo{font-size:22px;font-weight:800}.logo span{color:#c9a84c}';
        $html .= '.b{padding:32px}.t{font-size:18px;font-weight:700;margin-bottom:12px}';
        $html .= '.box{background:#18181b;border:1px solid #c9a84c;border-radius:8px;padding:20px;margin:16px 0;text-align:center}';
        $html .= '.btn{display:inline-block;background:#c9a84c;color:#09090b;font-weight:700;padding:12px 24px;border-radius:8px;text-decoration:none;font-size:14px;margin-top:16px}';
        $html .= '.f{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}';
        $html .= '</style></head><body>';
        $html .= '<div class="c"><div class="h"><div class="logo">Aurum<span> Journal</span> </div></div>';
        $html .= '<div class="b">';
        $html .= '<div class="t">🎁 Tu beneficies d&#39;un acces gratuit !</div>';
        $html .= '<p style="font-size:13px;color:#a1a1aa;margin-bottom:16px">Bonjour ' . htmlspecialchars($username) . ', l&#39;administrateur t&#39;a accordé un accès gratuit illimité.</p>';
        $html .= '<div class="box"><div style="font-size:36px;margin-bottom:8px">🎁</div>';
        $html .= '<div style="font-size:16px;font-weight:700;color:#c9a84c">Acces gratuit active</div>';
        $html .= '<div style="font-size:12px;color:#71717a;margin-top:4px">Duree indeterminee</div></div>';
        $html .= '<a href="' . $siteUrl . '" class="btn">Accéder à mon journal</a>';
        $html .= '</div><div class="f">Trade Journal · Email automatique</div></div></body></html>';
        return $html;
    }

    // ── Email accès gratuit révoqué ───────────────────────────────
    public static function templateFreeAccessRevoked(string $username, string $pricingUrl): string {
        $html  = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><style>';
        $html .= 'body{font-family:Arial,sans-serif;background:#09090b;color:#e4e4e7;margin:0;padding:0}';
        $html .= '.c{max-width:560px;margin:40px auto;background:#111113;border:1px solid #27272a;border-radius:12px;overflow:hidden}';
        $html .= '.h{background:#18181b;padding:24px 32px;border-bottom:1px solid #27272a}';
        $html .= '.logo{font-size:22px;font-weight:800}.logo span{color:#c9a84c}';
        $html .= '.b{padding:32px}.t{font-size:18px;font-weight:700;margin-bottom:12px}';
        $html .= '.box{background:#18181b;border:1px solid #f87171;border-radius:8px;padding:16px;margin:16px 0}';
        $html .= '.btn{display:inline-block;background:#c9a84c;color:#09090b;font-weight:700;padding:12px 24px;border-radius:8px;text-decoration:none;font-size:14px;margin-top:16px}';
        $html .= '.f{padding:16px 32px;font-size:11px;color:#52525b;border-top:1px solid #27272a}';
        $html .= '</style></head><body>';
        $html .= '<div class="c"><div class="h"><div class="logo">Aurum<span> Journal</span> </div></div>';
        $html .= '<div class="b">';
        $html .= '<div class="t">Info : Ton acces gratuit a pris fin</div>';
        $html .= '<p style="font-size:13px;color:#a1a1aa;margin-bottom:16px">Bonjour ' . htmlspecialchars($username) . ', ton accès gratuit a été révoqué par l&#39;administrateur.</p>';
        $html .= '<div class="box"><p style="font-size:13px;color:#a1a1aa;margin:0">Pour continuer a utiliser le journal, souscris a un abonnement.</p></div>';
        $html .= '<a href="' . $pricingUrl . '" class="btn">Voir les abonnements</a>';
        $html .= '</div><div class="f">Trade Journal · Email automatique</div></div></body></html>';
        return $html;
    }
}
