<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Lang;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;

$rootDir = dirname(__DIR__);
require $rootDir . '/app/autoload.php';

$config = Config::fromFile($rootDir . '/config.php');

$timezone = (string) $config->get('timezone', 'Africa/Cairo');
date_default_timezone_set($timezone);

$logDir = (string) $config->get('log_path', $rootDir . '/storage/logs');
$logger = new Logger($logDir);
$logger->registerHandlers($config->isProduction());

$defaultLocale = (string) $config->get('default_locale', 'en');
$lang = new Lang($rootDir . '/lang', $defaultLocale);

$baseUrl = (string) $config->get('base_url', '');
$url = new Url($baseUrl, $lang);
$request = Request::fromGlobals($url->basePath());

/** @var array<string, mixed> $sessionConfig */
$sessionConfig = is_array($config->get('session')) ? $config->get('session') : [];
$session = new Session($sessionConfig, $url->basePath() === '' ? '/' : $url->basePath() . '/', $request->isHttps());
$csrf = new Csrf($session);

$view = new View($rootDir . '/views');
$view->share('request', $request);
$view->share('csrf', $csrf);

/** @var array<string, mixed> $dbConfig */
$dbConfig = is_array($config->get('db')) ? $config->get('db') : [];
$db = new Database($dbConfig);

$router = new Router();
$registerRoutes = require $rootDir . '/app/routes.php';
$registerRoutes($router, $db->pdo(), $lang, $url, $view, $rootDir, $session, $csrf, $defaultLocale, (string) $config->get('setup_key', ''));

$response = $router->dispatch($request);
header_remove('X-Powered-By');
$response->send();
