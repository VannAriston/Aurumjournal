<?php
class PricingController extends Controller {
    private SubscriptionModel $sub;

    public function __construct() { $this->sub = new SubscriptionModel(); }

    // ── Page tarifs publique ─────────────────────────────────────
    public function index(): void {
        $userSub = null;
        if (!empty($_SESSION['user_id'])) {
            $userSub = $this->sub->getByUser($_SESSION['user_id']);
        }
        $this->view('pricing/index', [
            'userSub'    => $userSub,
            'flash'      => $this->getFlash(),
            'csrf_token' => $this->generateCsrf(),
        ], !empty($_SESSION['user_id']) ? 'main' : 'auth');
    }

    // ── Initier paiement Stripe ──────────────────────────────────
    public function stripeCheckout(): void {
        $this->requireAuth();
        $this->verifyCsrf();

        $plan   = in_array($_POST['plan'] ?? '', ['monthly','annual']) ? $_POST['plan'] : 'monthly';
        $amount = $plan === 'annual' ? PRICE_ANNUAL : PRICE_MONTHLY;
        $uid    = $_SESSION['user_id'];

        // Appel API Stripe (Sessions Checkout)
        $payload = http_build_query([
            'payment_method_types[]'                   => 'card',
            'line_items[0][price_data][currency]'      => 'eur',
            'line_items[0][price_data][unit_amount]'   => (int)($amount * 100),
            'line_items[0][price_data][product_data][name]' => 'Journal de Trading — ' . ($plan === 'annual' ? 'Abonnement Annuel' : 'Abonnement Mensuel'),
            'line_items[0][quantity]'                  => 1,
            'mode'                                     => 'payment',
            'success_url'                              => APP_URL . '/index.php/subscription/stripe/success?session_id={CHECKOUT_SESSION_ID}&plan=' . $plan,
            'cancel_url'                               => APP_URL . '/index.php/pricing',
            'client_reference_id'                      => $uid,
            'customer_email'                           => (new UserModel())->findById($uid)['email'] ?? '',
        ]);

        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_USERPWD        => STRIPE_SECRET_KEY . ':',
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if (isset($response['url'])) {
            header('Location: ' . $response['url']);
            exit;
        }

        error_log('[Stripe] Erreur checkout : ' . json_encode($response));
        $this->flash('error', 'Erreur lors de la création du paiement Stripe. Réessaie.');
        $this->redirect('/pricing');
    }

    // ── Retour Stripe après paiement réussi ─────────────────────
    public function stripeSuccess(): void {
        $this->requireAuth();
        $sessionId = $this->sanitize($_GET['session_id'] ?? '');
        $plan      = in_array($_GET['plan'] ?? '', ['monthly','annual']) ? $_GET['plan'] : 'monthly';
        $uid       = $_SESSION['user_id'];

        if (!$sessionId) { $this->redirect('/pricing'); }

        // Vérifie la session Stripe
        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . $sessionId);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD        => STRIPE_SECRET_KEY . ':',
        ]);
        $session = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if (($session['payment_status'] ?? '') !== 'paid' || (int)($session['client_reference_id'] ?? 0) !== $uid) {
            $this->flash('error', 'Paiement non confirmé. Contacte le support.');
            $this->redirect('/pricing');
        }

        $amount = $plan === 'annual' ? PRICE_ANNUAL : PRICE_MONTHLY;
        $this->sub->activate($uid, $plan, 'stripe', $sessionId, $amount);
        $this->sub->logPayment($uid, $plan, $amount, 'stripe', $sessionId);

        // Email de confirmation
        try {
            $user   = (new UserModel())->findById($uid);
            $mailer = new Mailer();
            $html   = Mailer::templatePaymentConfirm($user['username'], $plan, $amount, 'Stripe');
            $mailer->send($user['email'], $user['username'], '✅ Paiement confirmé — Accès activé', $html);
        } catch (Exception $e) { error_log('[Mail] ' . $e->getMessage()); }

        $this->flash('success', '🎉 Paiement réussi ! Ton abonnement est activé.');
        $this->redirect('/dashboard');
    }

    // ── Initier paiement PayPal ──────────────────────────────────
    public function paypalCheckout(): void {
        $this->requireAuth();
        $this->verifyCsrf();

        $plan   = in_array($_POST['plan'] ?? '', ['monthly','annual']) ? $_POST['plan'] : 'monthly';
        $amount = $plan === 'annual' ? PRICE_ANNUAL : PRICE_MONTHLY;
        $uid    = $_SESSION['user_id'];

        // Obtenir token d'accès PayPal
        $token = $this->getPaypalToken();
        if (!$token) {
            $this->flash('error', 'Impossible de se connecter à PayPal. Réessaie.');
            $this->redirect('/pricing');
        }

        $baseUrl = PAYPAL_MODE === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';

        $payload = json_encode([
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount'      => ['currency_code' => 'EUR', 'value' => number_format($amount, 2, '.', '')],
                'description' => 'Journal de Trading — ' . ($plan === 'annual' ? 'Abonnement Annuel' : 'Abonnement Mensuel'),
                'custom_id'   => $uid . '|' . $plan,
            ]],
            'application_context' => [
                'return_url' => APP_URL . '/index.php/subscription/paypal/success',
                'cancel_url' => APP_URL . '/index.php/pricing',
                'brand_name' => APP_NAME,
                'locale'     => 'fr-FR',
            ],
        ]);

        $ch = curl_init($baseUrl . '/v2/checkout/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
        ]);
        $order = json_decode(curl_exec($ch), true);
        curl_close($ch);

        // Stocker plan en session pour le retour
        $_SESSION['paypal_plan'] = $plan;
        $_SESSION['paypal_uid']  = $uid;

        // Rediriger vers PayPal
        foreach ($order['links'] ?? [] as $link) {
            if ($link['rel'] === 'approve') {
                header('Location: ' . $link['href']);
                exit;
            }
        }

        error_log('[PayPal] Erreur order : ' . json_encode($order));
        $this->flash('error', 'Erreur PayPal. Réessaie.');
        $this->redirect('/pricing');
    }

    // ── Retour PayPal après approbation ─────────────────────────
    public function paypalSuccess(): void {
        $this->requireAuth();
        $orderId = $this->sanitize($_GET['token'] ?? '');
        $plan    = $_SESSION['paypal_plan'] ?? 'monthly';
        $uid     = $_SESSION['user_id'];

        if (!$orderId) { $this->redirect('/pricing'); }

        $token   = $this->getPaypalToken();
        $baseUrl = PAYPAL_MODE === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';

        // Capturer le paiement
        $ch = curl_init($baseUrl . '/v2/checkout/orders/' . $orderId . '/capture');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => '{}',
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
        ]);
        $capture = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if (($capture['status'] ?? '') !== 'COMPLETED') {
            $this->flash('error', 'Paiement PayPal non capturé. Contacte le support.');
            $this->redirect('/pricing');
        }

        $amount = $plan === 'annual' ? PRICE_ANNUAL : PRICE_MONTHLY;
        $this->sub->activate($uid, $plan, 'paypal', $orderId, $amount);
        $this->sub->logPayment($uid, $plan, $amount, 'paypal', $orderId);
        unset($_SESSION['paypal_plan'], $_SESSION['paypal_uid']);

        // Email de confirmation
        try {
            $user   = (new UserModel())->findById($uid);
            $mailer = new Mailer();
            $html   = Mailer::templatePaymentConfirm($user['username'], $plan, $amount, 'PayPal');
            $mailer->send($user['email'], $user['username'], '✅ Paiement confirmé — Accès activé', $html);
        } catch (Exception $e) { error_log('[Mail] ' . $e->getMessage()); }

        $this->flash('success', '🎉 Paiement PayPal confirmé ! Ton abonnement est activé.');
        $this->redirect('/dashboard');
    }

    // ── Mon abonnement ───────────────────────────────────────────
    public function mySubscription(): void {
        $this->requireAuth();
        $uid     = $_SESSION['user_id'];
        $access  = $this->sub->hasAccess($uid);
        $history = $this->sub->getPaymentHistory($uid);
        $this->view('subscription/index', [
            'access'     => $access,
            'history'    => $history,
            'flash'      => $this->getFlash(),
            'csrf_token' => $this->generateCsrf(),
        ]);
    }

    // ── Helper : token PayPal ────────────────────────────────────
    private function getPaypalToken(): ?string {
        $baseUrl = PAYPAL_MODE === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
        $ch = curl_init($baseUrl . '/v1/oauth2/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_USERPWD        => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $r = json_decode(curl_exec($ch), true);
        curl_close($ch);
        return $r['access_token'] ?? null;
    }
}
