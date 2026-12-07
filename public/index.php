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
if ($isApi) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
}

try {
    $pdo = require $root . '/config/db.php';
} catch (Throwable $e) {
    error_log($e->getMessage());
    if ($isApi) json_response(false, null, 'Server error', 500);
    http_response_code(500); echo 'Server error: could not connect to the database.'; exit;
}

$publicRead = $method === 'GET' && in_array($path, ['/api/recipes', '/api/meta/categories', '/api/meta/cuisines'], true);
if (!$publicRead) {
    $isVercel = getenv('VERCEL') === '1';
    if ($isVercel) {
        require $root . '/src/helpers/session.php';
        session_set_save_handler(new DatabaseSessionHandler($pdo), true);
    }
    session_name('savore_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isVercel || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require $root . '/src/helpers/auth.php';
require $root . '/src/helpers/database.php';
require $root . '/src/helpers/upload.php';
require $root . '/src/helpers/view.php';
require $root . '/vendor/autoload.php';
require $root . '/src/helpers/mailer.php';
require $root . '/src/controllers/AuthController.php';
require $root . '/src/controllers/RecipeController.php';
require $root . '/src/controllers/AdminController.php';
require $root . '/src/routes/api.php';

if ($isApi) {
    current_user($pdo);
    handle_api(substr($path, 5), $method, $pdo);
    exit;
}

if ($method !== 'GET') { http_response_code(405); echo 'Method not allowed'; exit; }
header('X-Content-Type-Options: nosniff');

switch ($path) {
    case '/':                 render('home', 'Home'); break;
    case '/catalog':          render('catalog', 'Recipe catalog'); break;
    case '/about':            render('about', 'About Us'); break;
    case '/login':
        if (current_user($pdo)) redirect('/catalog');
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
    case '/saved':            render('saved', 'Saved recipes', ['auth' => true]); break;
    case '/recipe':           render('recipe', 'Recipe'); break;
    case '/admin':
    case '/admin/users':     render('admin/users', 'User management', ['admin' => true]); break;
    case '/admin/recipes':   render('admin/recipes', 'Recipe moderation', ['admin' => true]); break;
    case '/admin/deletions': render('admin/deletions', 'Removal requests', ['admin' => true]); break;
    default:
        http_response_code(404);
        render('not-found', 'Not found');
}
