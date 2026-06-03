<?php
define('ROOT', str_replace('\\', '/', __DIR__));

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once ROOT . '/config/config.php';
require_once ROOT . '/config/Database.php';
require_once ROOT . '/lib/Mailer.php';
require_once ROOT . '/app/models/Model.php';
require_once ROOT . '/app/models/UserModel.php';
require_once ROOT . '/app/models/TradeModel.php';
require_once ROOT . '/app/models/TransactionModel.php';
require_once ROOT . '/app/models/NotebookModel.php';
require_once ROOT . '/app/models/StrategyModel.php';
require_once ROOT . '/app/models/StrategyModel.php';
require_once ROOT . '/app/models/InviteModel.php';
require_once ROOT . '/app/models/SubscriptionModel.php';
require_once ROOT . '/app/controllers/Controller.php';
require_once ROOT . '/app/controllers/AuthController.php';
require_once ROOT . '/app/controllers/TradeController.php';
require_once ROOT . '/app/controllers/DashboardController.php';
require_once ROOT . '/app/controllers/CalendarController.php';
require_once ROOT . '/app/controllers/WalletController.php';
require_once ROOT . '/app/controllers/NotebookController.php';
require_once ROOT . '/app/controllers/StrategyController.php';
require_once ROOT . '/app/controllers/StrategyController.php';
require_once ROOT . '/app/controllers/LegalController.php';
require_once ROOT . '/app/controllers/ProfileController.php';
require_once ROOT . '/app/controllers/AdminController.php';
require_once ROOT . '/app/controllers/PricingController.php';

session_start();

if (!empty($_SESSION['user_id']) && !isset($_SESSION['capital_initial'])) {
    $u    = new UserModel();
    $user = $u->findById($_SESSION['user_id']);
    $_SESSION['capital_initial'] = (float)($user['capital_initial'] ?? $user['capital'] ?? 1000);
    $_SESSION['monthly_goal']    = (float)($user['monthly_goal'] ?? 0);
    $_SESSION['role']            = $user['role'] ?? 'user';
    $_SESSION['last_activity']   = time();
}

$base   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$rawUri = str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$uri    = '/' . ltrim(substr($rawUri, strlen($base)), '/');
$uri    = preg_replace('#^/index\.php#', '', $uri);
$uri    = rtrim($uri, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

$routes = [
    'GET' => [
        '/'                          => ['DashboardController', 'index'],
        '/dashboard'                 => ['DashboardController', 'index'],
        '/legal/mentions'            => ['LegalController', 'mentions'],
        '/legal/cgv'                => ['LegalController', 'cgv'],
        '/trades'                    => ['TradeController',     'index'],
        '/trades/create'             => ['TradeController',     'create'],
        '/trades/edit'               => ['TradeController',     'edit'],
        '/trades/delete'             => ['TradeController',     'delete'],
        '/trades/export'             => ['TradeController',     'export'],
        '/trades/screenshot'         => ['TradeController',     'screenshot'],
        '/calendar'                  => ['CalendarController',  'index'],
        '/wallet'                    => ['WalletController',    'index'],
        '/wallet/delete'             => ['WalletController',    'delete'],
        '/notebook'                  => ['NotebookController',  'index'],
        '/strategy'                  => ['StrategyController',  'index'],
        '/profile'                   => ['ProfileController',   'index'],
        '/admin'                     => ['AdminController',     'index'],
        '/pricing'                   => ['PricingController',   'index'],
        '/subscription'              => ['PricingController',   'mySubscription'],
        '/subscription/stripe/success' => ['PricingController', 'stripeSuccess'],
        '/subscription/paypal/success' => ['PricingController', 'paypalSuccess'],
        '/auth/login'                => ['AuthController',      'loginForm'],
        '/auth/logout'               => ['AuthController',      'logout'],
        '/auth/register'             => ['AuthController',      'registerForm'],
        '/auth/request'              => ['AuthController',      'requestForm'],
    ],
    'POST' => [
        '/trades/store'              => ['TradeController',     'store'],
        '/trades/update'             => ['TradeController',     'update'],
        '/calendar/goal'             => ['CalendarController',  'setGoal'],
        '/wallet/store'              => ['WalletController',    'store'],
        '/wallet/initial'            => ['WalletController',    'setInitial'],
        '/notebook/save'             => ['NotebookController',  'save'],
        '/strategy/create'           => ['StrategyController','createChecklist'],
    
        '/strategy/rename'           => ['StrategyController',  'renameChecklist'],
        '/strategy/delete'           => ['StrategyController',  'deleteChecklist'],
        '/strategy/item/add'         => ['StrategyController',  'addItem'],
        '/strategy/item/toggle'      => ['StrategyController',  'toggleItem'],
        '/strategy/item/delete'      => ['StrategyController',  'deleteItem'],
        '/strategy/item/rename'      => ['StrategyController',  'renameItem'],
        '/strategy/reset'            => ['StrategyController',  'resetChecklist'],
        '/strategy/reset-all'        => ['StrategyController',  'resetAll'],
        '/profile/update'            => ['ProfileController',   'updateProfile'],
        '/profile/password'          => ['ProfileController',   'updatePassword'],
        '/admin/approve'             => ['AdminController',     'approveRequest'],
        '/admin/reject'              => ['AdminController',     'rejectRequest'],
        '/admin/request/delete'      => ['AdminController',     'deleteRequest'],
        '/admin/role'                => ['AdminController',     'setRole'],
        '/admin/delete'              => ['AdminController',     'deleteUser'],
        '/admin/reset-password'      => ['AdminController',     'resetPassword'],
        '/admin/subscription/grant'  => ['AdminController',     'grantFreeAccess'],
        '/admin/subscription/revoke' => ['AdminController',     'revokeFreeAccess'],
        '/subscription/stripe'       => ['PricingController',   'stripeCheckout'],
        '/subscription/paypal'       => ['PricingController',   'paypalCheckout'],
        '/auth/login'                => ['AuthController',      'login'],
        '/auth/register'             => ['AuthController',      'register'],
        '/auth/request'              => ['AuthController',      'sendRequest'],
        '/auth/goal'                 => ['AuthController',      'updateGoal'],
    ],
];

$handler = $routes[$method][$uri] ?? null;
if ($handler) {
    [$class, $action] = $handler;
    (new $class())->$action();
} else {
    http_response_code(404);
    echo '<div style="font-family:monospace;padding:40px;background:#09090b;color:#e4e4e7;min-height:100vh">';
    echo '<h2>404 — Page introuvable</h2>';
    echo '<p style="color:#71717a;margin-top:8px">URI : ' . htmlspecialchars($uri) . '</p>';
    echo '</div>';
}
