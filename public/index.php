<?php
declare(strict_types=1);

// PHP's built-in server: let it serve real files (assets, uploads) itself.
// Run with: php -S localhost:8000 -t public public/index.php
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '');
    if (is_file($file)) return false;
}

$root = dirname(__DIR__);
require $root . '/src/helpers/response.php';

// Work out where the app is mounted (e.g. "" on a vhost, "/savore/public" under XAMPP htdocs).
$GLOBALS['SAVORE_BASE'] = PHP_SAPI === 'cli-server' ? '' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($GLOBALS['SAVORE_BASE'] !== '' && str_starts_with($uri, $GLOBALS['SAVORE_BASE'])) $uri = substr($uri, strlen($GLOBALS['SAVORE_BASE']));
$path = '/' . trim($uri, '/');
if ($path === '/index.php') $path = '/';
$method = $_SERVER['REQUEST_METHOD'];

$isApi = $path === '/api' || str_starts_with($path, '/api/');
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: frame-ancestors 'none'");
header('X-Frame-Options: DENY');
$bufferLevel = ob_get_level();
ob_start();
set_exception_handler(static function (Throwable $error) use ($isApi, $bufferLevel): void {
    error_log($error->getMessage());
    send_server_error($isApi, $bufferLevel);
});
register_shutdown_function(static function () use ($isApi, $bufferLevel): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true) && !headers_sent()) {
        send_server_error($isApi, $bufferLevel);
    }
});
if ($isApi) header('Content-Type: application/json; charset=utf-8');

require $root . '/src/helpers/auth.php';
require $root . '/src/helpers/database.php';
require $root . '/src/helpers/view.php';

$publicRead = $method === 'GET' && in_array($path, ['/api/recipes', '/api/meta/categories', '/api/meta/cuisines'], true);
if (!$publicRead && (isset($_COOKIE['savore_session']) || ($method === 'POST' && $path === '/api/auth/login'))) {
    $isVercel = getenv('VERCEL') === '1';
    if ($isVercel) {
        require $root . '/src/helpers/session.php';
        session_set_save_handler(new DatabaseSessionHandler(database()), true);
    }
    session_name('savore_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isVercel || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!timed('session', static fn () => session_start())) {
        throw new RuntimeException('Could not start session');
    }
}

if ($isApi) {
    require $root . '/src/helpers/upload.php';
    require $root . '/vendor/autoload.php';
    require $root . '/src/helpers/mailer.php';
    require $root . '/src/controllers/AuthController.php';
    require $root . '/src/controllers/RecipeController.php';
    require $root . '/src/controllers/AdminController.php';
    require $root . '/src/routes/api.php';
    current_user();
    handle_api(substr($path, 5), $method, database());
    exit;
}

if ($method !== 'GET') { finish_response(); http_response_code(405); echo 'Method not allowed'; exit; }

if (in_array($path, ['/catalog', '/profile', '/recipe', '/create', '/recipe/edit', '/my-recipes'], true)) {
    require $root . '/src/controllers/RecipeController.php';
}
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require $root . '/src/controllers/AdminController.php';
}

switch ($path) {
    case '/':                 render('home', 'Home'); break;
    case '/catalog':          render('catalog', 'Recipe catalog'); break;
    case '/about':            render('about', 'About Us'); break;
    case '/login':
        $user = current_user();
        if ($user) redirect(sign_in_path($user['role']));
        render('login', 'Log in');
        break;
    case '/register':         render('register', 'Join'); break;
    case '/account':          render('account', 'Account', ['auth' => true]); break;
    case '/verify-email':     render('verify-email', 'Verify email'); break;
    case '/forgot-password':  render('forgot-password', 'Forgot password'); break;
    case '/reset-password':   render('reset-password', 'Reset password'); break;
    case '/create':           render('create', 'Create recipe', ['auth' => true]); break;
    case '/my-recipes':       render('my-recipes', 'My Recipes', ['auth' => true]); break;
    case '/recipe/edit':      render('create', 'Edit recipe', ['auth' => true, 'editing' => true]); break;
    case '/profile':          render('public-profile', 'Profile'); break;
    case '/saved':            render('saved', 'Saved recipes', ['auth' => true]); break;
    case '/recipe':           render('recipe', 'Recipe'); break;
    case '/admin':
    case '/admin/users':     render('admin/users', 'User management', ['admin' => true]); break;
    case '/admin/recipes':   render('admin/recipes', 'Recipe moderation', ['admin' => true]); break;
    case '/admin/archived-recipes': render('admin/archived-recipes', 'Archived recipes', ['admin' => true]); break;
    case '/admin/reports':   render('admin/reports', 'Content reports', ['admin' => true]); break;
    case '/admin/deletions': render('admin/deletions', 'Removal requests', ['admin' => true]); break;
    default:
        http_response_code(404);
        render('not-found', 'Not found');
}
