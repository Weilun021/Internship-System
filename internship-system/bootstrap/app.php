<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Application;
use App\Core\Auth;
use App\Core\Router;
use App\Core\Session;
use App\Http\Request;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Events\Dispatcher;
use Illuminate\Pagination\Paginator;

require_once dirname(__DIR__).'/vendor/autoload.php';

$GLOBALS['internshipNativeApplication'] = $application = new Application(dirname(__DIR__));
Dotenv\Dotenv::create(\Illuminate\Support\Env::getRepository(), $application->root)->safeLoad();
date_default_timezone_set('UTC');
$environment = env('APP_ENV', 'production');
$local = in_array($environment, ['local', 'testing'], true);
config([
    'app.env' => $environment, 'app.name' => 'TAR UMT Internship Management',
    'app.key' => env('APP_KEY'), 'app.debug' => $local && env('APP_DEBUG', false),
    'auth.email_verification_required' => $local ? env('EMAIL_VERIFICATION_REQUIRED', true) : true,
    'session.secure' => ! $local || env('SESSION_SECURE_COOKIE', false),
    'mail.default' => env('MAIL_MAILER', 'smtp'),
    'mail.support_address' => env('SUPPORT_EMAIL', ''),
    'mail.host' => env('MAIL_HOST'), 'mail.port' => env('MAIL_PORT', 587),
    'mail.username' => env('MAIL_USERNAME'), 'mail.password' => env('MAIL_PASSWORD'),
    'mail.encryption' => env('MAIL_SCHEME', 'smtp'), 'mail.from.address' => env('MAIL_FROM_ADDRESS'),
    'mail.from.name' => env('MAIL_FROM_NAME', 'Internship portal'),
    'filesystems.private_root' => env('PRIVATE_STORAGE_ROOT', storage_path('app/private')),
]);
$application->configure('integration', require $application->root.'/config/integration.php');
foreach (['app/private', 'logs', 'framework/native-sessions', 'framework/limits'] as $directory) {
    $path = storage_path($directory);
    if (! is_dir($path) && ! mkdir($path, 0700, true) && ! is_dir($path)) {
        throw new RuntimeException('Private application storage is unavailable.');
    }
}

$capsule = new Capsule;
$capsule->addConnection([
    'driver' => env('DB_CONNECTION', 'mysql'),
    'host' => env('DB_HOST', '127.0.0.1'), 'port' => env('DB_PORT', 3306),
    'database' => env('DB_DATABASE', 'internship_management'),
    'username' => env('DB_USERNAME'), 'password' => env('DB_PASSWORD'),
    'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
    'foreign_key_constraints' => true, 'strict' => true,
]);
$capsule->setEventDispatcher(new Dispatcher(new Container));
$capsule->setAsGlobal();
$capsule->bootEloquent();
$capsule->getConnection()->setTransactionManager(new DatabaseTransactionsManager);
$appRequest = Request::createFromGlobals();
$appRequest->enableHttpMethodParameterOverride();
$application->instance(Request::class, $appRequest);
$application->instance(Session::class, new Session);
$application->instance(Auth::class, new Auth);
Paginator::currentPageResolver(fn ($name = 'page') => max(1, request()->integer($name, 1)));
Paginator::currentPathResolver(fn () => request()->url());
Paginator::queryStringResolver(fn () => request()->query());

require $application->root.'/routes/web.php';
Router::prefix('api')->group(fn () => require $application->root.'/routes/api.php');

return $application;
